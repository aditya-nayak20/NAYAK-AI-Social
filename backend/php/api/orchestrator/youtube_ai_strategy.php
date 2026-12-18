<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['channel_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='GENERATE_STRATEGY_DRAFT')json_response(['error'=>'Channel and explicit draft request required'],422);
try{
 $pdo=db();$q=$pdo->prepare("SELECT c.external_id,c.name,yc.google_channel_id,yc.token_ciphertext,ap.niche,ap.language,ap.video_format,ap.content_instructions FROM channels c JOIN youtube_connections yc ON yc.channel_id=c.id LEFT JOIN channel_ai_profiles ap ON ap.channel_id=c.id WHERE c.id=? AND c.platform='youtube'");
 $q->execute([$id]);$channel=$q->fetch();
 if(!$channel||!is_string($channel['external_id'])||!hash_equals((string)$channel['external_id'],(string)$channel['google_channel_id']))json_response(['error'=>'Matching YouTube connection required'],409);
 $token=youtube_decrypt((string)$channel['token_ciphertext']);$access=(string)($token['access_token']??'');
 if($access==='')json_response(['error'=>'Refresh YouTube OAuth first'],409);
 $identity=youtube_http('https://www.googleapis.com/youtube/v3/channels?part=id&mine=true&maxResults=1',[],$access);
 if(!hash_equals((string)$channel['external_id'],(string)($identity['items'][0]['id']??'')))json_response(['error'=>'Google channel mismatch'],409);
 $q=$pdo->prepare("SELECT youtube_video_id FROM youtube_private_uploads WHERE channel_id=? AND status='uploaded' AND youtube_video_id IS NOT NULL ORDER BY updated_at DESC LIMIT 15");
 $q->execute([$id]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);$observed=[];
 if($ids){
  $url='https://www.googleapis.com/youtube/v3/videos?'.http_build_query(['part'=>'snippet,statistics,status','id'=>implode(',',$ids),'maxResults'=>15]);
  $data=youtube_http($url,[],$access);
  foreach(($data['items']??[]) as $video){
   if(!is_array($video)||!hash_equals((string)$channel['external_id'],(string)($video['snippet']['channelId']??''))||($video['status']['privacyStatus']??'')!=='public'||!isset($video['statistics']['viewCount']))continue;
   $title=mb_substr(trim((string)($video['snippet']['title']??'')),0,180);
   if($title==='')continue;
   $date=$video['snippet']['publishedAt']??null;
   $age=is_string($date)&&strtotime($date)!==false?max(0,(int)floor((time()-strtotime($date))/86400)):null;
   $observed[]=['title'=>$title,'views'=>(int)$video['statistics']['viewCount'],'age_days'=>$age];
  }
 }
 $base=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
 if(!in_array($base,['http://127.0.0.1:8018','http://localhost:8018'],true))throw new RuntimeException('Only local AI endpoint permitted');
 $key=app_config('APP_WRITE_TOKEN');if(strlen($key)<24)throw new RuntimeException('Write token missing');
 $body=json_encode(['niche'=>$channel['niche']?:'General','language'=>$channel['language']?:'Hindi','format'=>$channel['video_format']?:'shorts','editorial_instructions'=>$channel['content_instructions']?:'','videos'=>$observed],JSON_THROW_ON_ERROR);
 $ch=curl_init($base.'/api/agents/strategy');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$key],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>115,CURLOPT_FOLLOWLOCATION=>false]);
 $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($raw)||$status!==200||strlen($raw)>25000)throw new RuntimeException('Local strategist unavailable');
 $result=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if(!is_string($result['draft']??null)||trim($result['draft'])==='')throw new RuntimeException('Invalid strategy response');
 json_response(['channel_id'=>$id,'channel_name'=>$channel['name'],'draft'=>$result['draft'],'model'=>$result['model']??'unknown','sample_size'=>count($observed),'review_required'=>true,'saved'=>false,'publishing_enabled'=>false]);
}catch(Throwable $e){error_log('[NAYAK strategist] '.$e->getMessage());json_response(['error'=>'AI strategy unavailable; check OAuth, FastAPI, OpenRouter and API quota'],502);}
