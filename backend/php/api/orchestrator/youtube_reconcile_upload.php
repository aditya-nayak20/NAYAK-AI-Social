<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['media_job_id']??null,FILTER_VALIDATE_INT);
$videoId=(string)($d['youtube_video_id']??'');
if(!$id||$id<1||!preg_match('/^[A-Za-z0-9_-]{11}$/D',$videoId)||($d['confirmation']??'')!=='RECONCILE_EXISTING_YOUTUBE_VIDEO')json_response(['error'=>'Existing YouTube video ID and explicit reconciliation required'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT u.status,c.external_id,yc.google_channel_id,yc.token_ciphertext FROM youtube_private_uploads u JOIN channels c ON c.id=u.channel_id JOIN youtube_connections yc ON yc.channel_id=c.id WHERE u.media_job_id=?");
 $q->execute([$id]);$row=$q->fetch();
 if(!$row||$row['status']!=='uncertain'||!hash_equals((string)$row['external_id'],(string)$row['google_channel_id']))json_response(['error'=>'Only uncertain attempts with matching connected channel can be reconciled'],409);
 $tokens=youtube_decrypt($row['token_ciphertext']);$access=(string)($tokens['access_token']??'');
 if($access==='')json_response(['error'=>'Refresh OAuth connection first'],409);
 $data=youtube_http('https://www.googleapis.com/youtube/v3/videos?'.http_build_query(['part'=>'snippet,status','id'=>$videoId]),[],$access);
 $video=$data['items'][0]??null;
 if(!is_array($video)||!hash_equals((string)$row['external_id'],(string)($video['snippet']['channelId']??'')))json_response(['error'=>'Video not found on expected YouTube channel'],409);
 if(($video['status']['privacyStatus']??'')!=='private')json_response(['error'=>'Video is not private; inspect YouTube Studio manually'],409);
 $q=$pdo->prepare("UPDATE youtube_private_uploads SET status='uploaded',youtube_video_id=?,error_message=NULL WHERE media_job_id=? AND status='uncertain'");
 $q->execute([$videoId,$id]);
 if($q->rowCount()!==1)json_response(['error'=>'Upload state changed during reconciliation'],409);
 json_response(['media_job_id'=>$id,'status'=>'uploaded','youtube_video_id'=>$videoId,'reconciled'=>true,'new_upload_performed'=>false]);
}catch(Throwable $e){error_log('[NAYAK YouTube reconcile] '.$e->getMessage());json_response(['error'=>'Reconciliation failed; inspect Google account and logs'],502);}
