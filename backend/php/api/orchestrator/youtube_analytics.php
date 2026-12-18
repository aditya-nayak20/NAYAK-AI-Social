<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $channels=$pdo->query("SELECT c.id,c.name,c.external_id,yc.google_channel_id,yc.token_ciphertext FROM channels c LEFT JOIN youtube_connections yc ON yc.channel_id=c.id WHERE c.platform='youtube' ORDER BY c.id")->fetchAll();
 $out=[];
 foreach($channels as $c){
  $item=['channel_id'=>(int)$c['id'],'name'=>$c['name'],'connected'=>false,'status'=>'not_connected','subscribers'=>null,'views'=>null,'videos'=>null,'recent_uploads'=>[]];
  if(!is_string($c['token_ciphertext'])||!is_string($c['external_id'])||$c['external_id']===''||!hash_equals($c['external_id'],(string)$c['google_channel_id'])){$out[]=$item;continue;}
  $item['connected']=true;
  try{
   $tokens=youtube_decrypt($c['token_ciphertext']);$access=(string)($tokens['access_token']??'');
   if($access==='')throw new RuntimeException('Access token unavailable');
   $api='https://www.googleapis.com/youtube/v3/channels?part=id,statistics&mine=true&maxResults=1';
   $data=youtube_http($api,[],$access);$record=$data['items'][0]??null;
   if(!is_array($record)||!hash_equals($c['external_id'],(string)($record['id']??'')))throw new RuntimeException('Connected account identity mismatch');
   $stats=$record['statistics']??[];
   $item['status']='ok';
   $item['subscribers']=!empty($stats['hiddenSubscriberCount'])?null:(isset($stats['subscriberCount'])?(string)$stats['subscriberCount']:null);
   $item['views']=isset($stats['viewCount'])?(string)$stats['viewCount']:null;
   $item['videos']=isset($stats['videoCount'])?(string)$stats['videoCount']:null;
   $q=$pdo->prepare("SELECT u.media_job_id,u.youtube_video_id,u.status,u.updated_at FROM youtube_private_uploads u WHERE u.channel_id=? ORDER BY u.updated_at DESC LIMIT 10");$q->execute([$c['id']]);$item['recent_uploads']=$q->fetchAll();
  }catch(Throwable $e){error_log('[NAYAK analytics channel '.$c['id'].'] '.$e->getMessage());$item['status']='unavailable_or_expired';}
  $out[]=$item;
 }
 json_response(['channels'=>$out,'source'=>'YouTube Data API channels.list + local upload history','note'=>'Channel lifetime totals, not per-video engagement analytics; missing values are null','automatic_uploads'=>false]);
}catch(Throwable $e){server_error($e);}
