<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid channel_id required'],422);
try{
 $pdo=db();$q=$pdo->prepare("SELECT c.name,c.external_id,yc.google_channel_id,yc.token_ciphertext FROM channels c JOIN youtube_connections yc ON yc.channel_id=c.id WHERE c.id=? AND c.platform='youtube'");
 $q->execute([$id]);$channel=$q->fetch();
 if(!$channel||!is_string($channel['external_id'])||!hash_equals($channel['external_id'],(string)$channel['google_channel_id']))json_response(['error'=>'Connected YouTube channel required'],409);
 $token=youtube_decrypt((string)$channel['token_ciphertext']);$access=(string)($token['access_token']??'');
 if($access==='')json_response(['error'=>'Refresh OAuth connection'],409);
 $identity=youtube_http('https://www.googleapis.com/youtube/v3/channels?part=id&mine=true&maxResults=1',[],$access);
 if(!hash_equals((string)$channel['external_id'],(string)($identity['items'][0]['id']??'')))json_response(['error'=>'Google channel identity mismatch'],409);
 $q=$pdo->prepare("SELECT youtube_video_id FROM youtube_private_uploads WHERE channel_id=? AND status='uploaded' AND youtube_video_id IS NOT NULL ORDER BY updated_at DESC LIMIT 25");
 $q->execute([$id]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
 if(!$ids)json_response(['channel_id'=>$id,'sample_size'=>0,'recommendations'=>[['kind'=>'data','text'=>'No confirmed tracked videos yet. Review your content manually before making performance decisions.']],'topics'=>[],'method'=>'deterministic_heuristics','note'=>'Not AI-generated or predictive']);
 $data=youtube_http('https://www.googleapis.com/youtube/v3/videos?'.http_build_query(['part'=>'id,snippet,statistics,status','id'=>implode(',',$ids),'maxResults'=>25]),[],$access);
 $rows=[];
 foreach(($data['items']??[]) as $v){
  if(!is_array($v)||!hash_equals((string)$channel['external_id'],(string)($v['snippet']['channelId']??'')))continue;
  if(($v['status']['privacyStatus']??'')!=='public')continue;
  if(!isset($v['statistics']['viewCount'])||!is_numeric($v['statistics']['viewCount']))continue;
  $title=trim((string)($v['snippet']['title']??''));if($title==='')continue;
  $views=(int)$v['statistics']['viewCount'];$likes=isset($v['statistics']['likeCount'])?(int)$v['statistics']['likeCount']:null;
  $rows[]=['title'=>$title,'views'=>$views,'likes'=>$likes,'published_at'=>$v['snippet']['publishedAt']??null];
 }
 usort($rows,static fn($a,$b)=>$b['views']<=>$a['views']);
 $count=count($rows);$recommendations=[];$topics=[];
 if($count<3){$recommendations[]=['kind'=>'data','text'=>'Fewer than 3 public videos with view counts. Evidence is insufficient for reliable topic ranking.'];}
 else{
  $top=array_slice($rows,0,min(3,$count));
  $recommendations[]=['kind'=>'observation','text'=>'These are the highest-viewed videos in the small tracked public sample, not proof that their topics caused higher performance.'];
  foreach($top as $v){
   $topics[]=['suggestion'=>'Consider a new, original follow-up exploring a different question related to: '.$v['title'],'source_title'=>$v['title'],'source_views'=>$v['views']];
  }
  $recommendations[]=['kind'=>'experiment','text'=>'Test one new original topic at a time and compare performance after similar time since publication. Account for audience size and video age.'];
 }
 json_response(['channel_id'=>$id,'channel_name'=>$channel['name'],'sample_size'=>$count,'public_videos'=>$rows,'recommendations'=>$recommendations,'topics'=>$topics,'method'=>'deterministic_heuristics','note'=>'Public video lifetime views only. No causal inference, forecasting, automatic drafting or uploading.']);
}catch(Throwable $e){error_log('[NAYAK performance advisor] '.$e->getMessage());json_response(['error'=>'Performance advisor unavailable; check Google OAuth and quota'],502);}
