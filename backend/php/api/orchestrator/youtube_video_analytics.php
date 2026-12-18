<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('GET');require_local_request();
$channelId=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
if(!$channelId||$channelId<1)json_response(['error'=>'Valid channel_id required'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT c.id,c.name,c.external_id,yc.google_channel_id,yc.token_ciphertext FROM channels c JOIN youtube_connections yc ON yc.channel_id=c.id WHERE c.id=? AND c.platform='youtube'");
 $q->execute([$channelId]);$channel=$q->fetch();
 if(!$channel||!is_string($channel['external_id'])||!hash_equals((string)$channel['external_id'],(string)$channel['google_channel_id']))json_response(['error'=>'Matching YouTube connection required'],409);
 $tokens=youtube_decrypt((string)$channel['token_ciphertext']);$access=(string)($tokens['access_token']??'');
 if($access==='')json_response(['error'=>'Refresh YouTube connection first'],409);
 $identity=youtube_http('https://www.googleapis.com/youtube/v3/channels?part=id&mine=true&maxResults=1',[],$access);
 if(!hash_equals((string)$channel['external_id'],(string)($identity['items'][0]['id']??'')))json_response(['error'=>'Authenticated Google channel does not match'],409);
 $q=$pdo->prepare("SELECT media_job_id,youtube_video_id,updated_at FROM youtube_private_uploads WHERE channel_id=? AND status='uploaded' AND youtube_video_id IS NOT NULL ORDER BY updated_at DESC LIMIT 25");
 $q->execute([$channelId]);$tracked=$q->fetchAll();
 if(!$tracked)json_response(['channel_id'=>$channelId,'channel_name'=>$channel['name'],'videos'=>[],'source'=>'YouTube Data API','note'=>'No confirmed locally tracked uploads']);
 $ids=array_column($tracked,'youtube_video_id');
 $url='https://www.googleapis.com/youtube/v3/videos?'.http_build_query(['part'=>'id,snippet,statistics,status,processingDetails','id'=>implode(',',$ids),'maxResults'=>25]);
 $data=youtube_http($url,[],$access);$found=[];
 foreach(($data['items']??[]) as $v){
  if(!is_array($v)||!isset($v['id'])||!in_array($v['id'],$ids,true))continue;
  if(!hash_equals((string)$channel['external_id'],(string)($v['snippet']['channelId']??'')))continue;
  $found[$v['id']]=$v;
 }
 $videos=[];
 foreach($tracked as $t){
  $v=$found[$t['youtube_video_id']]??null;
  $stat=is_array($v)?($v['statistics']??[]):[];
  $videos[]=['media_job_id'=>(int)$t['media_job_id'],'youtube_video_id'=>$t['youtube_video_id'],'available'=>is_array($v),
   'title'=>is_array($v)?($v['snippet']['title']??null):null,
   'published_at'=>is_array($v)?($v['snippet']['publishedAt']??null):null,
   'views'=>isset($stat['viewCount'])?(string)$stat['viewCount']:null,
   'likes'=>isset($stat['likeCount'])?(string)$stat['likeCount']:null,
   'comments'=>isset($stat['commentCount'])?(string)$stat['commentCount']:null,
   'privacy'=>is_array($v)?($v['status']['privacyStatus']??null):null,
   'processing'=>is_array($v)?($v['processingDetails']['processingStatus']??null):null];
 }
 json_response(['channel_id'=>$channelId,'channel_name'=>$channel['name'],'videos'=>$videos,'source'=>'YouTube Data API videos.list','note'=>'Current totals, not historical trends; unavailable metrics are null']);
}catch(Throwable $e){error_log('[NAYAK video analytics] '.$e->getMessage());json_response(['error'=>'YouTube video metrics unavailable; check OAuth connection and API quota'],502);}
