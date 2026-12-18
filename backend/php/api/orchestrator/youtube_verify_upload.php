<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['media_job_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='VERIFY_YOUTUBE_UPLOAD')json_response(['error'=>'Explicit verification required'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT u.status,u.youtube_video_id,c.external_id,yc.google_channel_id,yc.token_ciphertext FROM youtube_private_uploads u JOIN channels c ON c.id=u.channel_id JOIN youtube_connections yc ON yc.channel_id=c.id WHERE u.media_job_id=?");
 $q->execute([$id]);$row=$q->fetch();
 if(!$row||!in_array($row['status'],['uploaded','uncertain'],true)||!is_string($row['youtube_video_id'])||!preg_match('/^[A-Za-z0-9_-]{11}$/D',$row['youtube_video_id']))json_response(['error'=>'A recorded YouTube video ID is required; inspect YouTube Studio for uncertain uploads without an ID'],409);
 if(!hash_equals((string)$row['external_id'],(string)$row['google_channel_id']))json_response(['error'=>'Connected channel mismatch'],409);
 $tokens=youtube_decrypt($row['token_ciphertext']);$access=(string)($tokens['access_token']??'');
 if($access==='')json_response(['error'=>'Refresh YouTube OAuth token first'],409);
 $identity=youtube_http('https://www.googleapis.com/youtube/v3/channels?part=id&mine=true&maxResults=1',[],$access);
 if(!hash_equals((string)$row['external_id'],(string)($identity['items'][0]['id']??'')))json_response(['error'=>'OAuth account does not own target channel'],409);
 $url='https://www.googleapis.com/youtube/v3/videos?'.http_build_query(['part'=>'snippet,status,processingDetails','id'=>$row['youtube_video_id']]);
 $response=youtube_http($url,[],$access);$video=$response['items'][0]??null;
 if(!is_array($video))json_response(['media_job_id'=>$id,'verification'=>'not_visible','note'=>'Not visible through current OAuth token; do not assume deleted or safe to retry'],200);
 $owner=(string)($video['snippet']['channelId']??'');
 if(!hash_equals((string)$row['external_id'],$owner))json_response(['error'=>'YouTube video owner mismatch'],409);
 $privacy=(string)($video['status']['privacyStatus']??'unknown');
 json_response(['media_job_id'=>$id,'verification'=>'confirmed','youtube_video_id'=>$row['youtube_video_id'],'privacy'=>$privacy,'upload_status'=>(string)($video['status']['uploadStatus']??'unknown'),'processing_status'=>(string)($video['processingDetails']['processingStatus']??'unknown'),'automatic_retry'=>false]);
}catch(Throwable $e){error_log('[NAYAK YouTube verify] '.$e->getMessage());json_response(['error'=>'Verification failed; check token, Google API access and PHP logs'],502);}
