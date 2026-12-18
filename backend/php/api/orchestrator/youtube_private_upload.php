<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/youtube_oauth.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['media_job_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='UPLOAD_PRIVATE_VIDEO_'.$id)json_response(['error'=>'Exact manual upload confirmation required'],422);
if(app_config('ENABLE_YOUTUBE_UPLOAD')!=='1')json_response(['error'=>'YouTube upload is disabled in config'],403);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT m.output_filename,c.id AS channel_id,c.external_id,yc.google_channel_id,yc.token_ciphertext,yp.title,yp.description,yp.tags_json FROM orchestrator_media_jobs m JOIN orchestrator_video_final_reviews r ON r.media_job_id=m.id AND r.decision='approved' JOIN youtube_publishing_preparations yp ON yp.media_job_id=m.id AND yp.status='ready' JOIN projects p ON p.id=m.project_id JOIN channels c ON c.id=p.channel_id AND c.platform='youtube' AND c.enabled=1 JOIN youtube_connections yc ON yc.channel_id=c.id LEFT JOIN channel_production_controls pc ON pc.channel_id=c.id WHERE m.id=? AND m.status='rendered' AND yp.channel_id=c.id AND COALESCE(pc.paused,0)=0 FOR UPDATE");
 $q->execute([$id]);$row=$q->fetch();
 if(!$row||!is_string($row['external_id'])||$row['external_id']===''||!hash_equals($row['external_id'],(string)$row['google_channel_id'])||!hash_equals($row['external_id'],(string)($d['confirm_channel_id']??''))){$pdo->rollBack();json_response(['error'=>'Approved video and matching connected channel required'],409);}
 $q=$pdo->prepare('SELECT status FROM youtube_private_uploads WHERE media_job_id=?');$q->execute([$id]);
 if($q->fetchColumn()!==false){$pdo->rollBack();json_response(['error'=>'Upload already attempted; inspect status before any retry'],409);}
 $filename=(string)$row['output_filename'];
 if(!preg_match('/^render_[a-f0-9]{20}\.mp4$/D',$filename)){$pdo->rollBack();json_response(['error'=>'Invalid rendered filename'],422);}
 $path=realpath(__DIR__.'/../../../../ai_engine/storage/videos/'.$filename);
 $root=realpath(__DIR__.'/../../../../ai_engine/storage/videos');
 if(!$path||!$root||dirname($path)!==$root||!is_file($path)||is_link($path)||filesize($path)<1024||filesize($path)>2147483648){$pdo->rollBack();json_response(['error'=>'Local rendered MP4 missing or exceeds 2 GiB'],409);}
 $tokens=youtube_decrypt($row['token_ciphertext']);
 $scope=explode(' ',(string)($tokens['scope']??''));
 if(!in_array('https://www.googleapis.com/auth/youtube.upload',$scope,true)){$pdo->rollBack();json_response(['error'=>'Reconnect YouTube with upload permission enabled'],403);}
 $access=(string)($tokens['access_token']??'');
 if($access===''){$pdo->rollBack();json_response(['error'=>'Access token missing; refresh connection'],409);}
 $identity=youtube_http('https://www.googleapis.com/youtube/v3/channels?part=id&mine=true&maxResults=1',[],$access);
 if(!hash_equals((string)$row['external_id'],(string)($identity['items'][0]['id']??''))){$pdo->rollBack();json_response(['error'=>'OAuth identity does not match target channel'],409);}
 $q=$pdo->prepare("INSERT INTO youtube_private_uploads(media_job_id,channel_id,status) VALUES(?,?,'uploading')");$q->execute([$id,$row['channel_id']]);
 $pdo->commit();
 $tags=json_decode($row['tags_json'],true,512,JSON_THROW_ON_ERROR);
 $metadata=['snippet'=>['title'=>$row['title'],'description'=>$row['description'],'tags'=>$tags,'categoryId'=>'22'],'status'=>['privacyStatus'=>'private','selfDeclaredMadeForKids'=>false]];
 $ch=curl_init('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($metadata,JSON_THROW_ON_ERROR),CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$access,'Content-Type: application/json; charset=UTF-8','X-Upload-Content-Type: video/mp4','X-Upload-Content-Length: '.filesize($path)]]);
 $response=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($response)||$code!==200||!preg_match('/^Location:\s*(https:\/\/www\.googleapis\.com\/upload\/youtube\/v3\/videos[^\r\n]*)/mi',$response,$match))throw new RuntimeException('Upload session initiation failed');
 $uploadUrl=trim($match[1]);$fp=fopen($path,'rb');if(!$fp)throw new RuntimeException('Video file unavailable');
 $ch=curl_init($uploadUrl);
 curl_setopt_array($ch,[CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$fp,CURLOPT_INFILESIZE=>filesize($path),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>3600,CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$access,'Content-Type: video/mp4','Content-Length: '.filesize($path)]]);
 $body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);fclose($fp);
 $result=is_string($body)?json_decode($body,true):null;
 if($code!==200&&$code!==201)throw new RuntimeException('Upload response uncertain; inspect YouTube Studio before retry');
 $videoId=$result['id']??null;
 if(!is_string($videoId)||!preg_match('/^[A-Za-z0-9_-]{11}$/D',$videoId)||($result['status']['privacyStatus']??'')!=='private')throw new RuntimeException('Upload response missing video ID');
 $q=$pdo->prepare("UPDATE youtube_private_uploads SET status='uploaded',youtube_video_id=? WHERE media_job_id=? AND status='uploading'");$q->execute([$videoId,$id]);
 json_response(['media_job_id'=>$id,'status'=>'uploaded','youtube_video_id'=>$videoId,'privacy'=>'private','automatic_publishing'=>false]);
}catch(Throwable $e){
 if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
 error_log('[NAYAK YouTube upload] '.$e->getMessage());
 if(isset($pdo)&&isset($id)&&$id>0){try{$q=$pdo->prepare("UPDATE youtube_private_uploads SET status='uncertain',error_message='Check YouTube Studio before retry' WHERE media_job_id=? AND status='uploading'");$q->execute([$id]);}catch(Throwable $ignored){}}
 json_response(['error'=>'Upload failed or uncertain. Inspect YouTube Studio and local logs; automatic retry blocked.'],502);
}
