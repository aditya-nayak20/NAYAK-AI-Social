<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $q=$pdo->query("SELECT m.id AS media_job_id,m.output_filename,p.title AS project_title,c.id AS channel_id,c.name AS channel_name,c.external_id,CASE WHEN yc.channel_id IS NULL THEN 0 ELSE 1 END AS oauth_connected,yp.title,yp.description,yp.tags_json,yp.status FROM orchestrator_video_final_reviews r JOIN orchestrator_media_jobs m ON m.id=r.media_job_id JOIN projects p ON p.id=m.project_id JOIN channels c ON c.id=p.channel_id LEFT JOIN youtube_connections yc ON yc.channel_id=c.id AND yc.google_channel_id=c.external_id LEFT JOIN youtube_publishing_preparations yp ON yp.media_job_id=m.id WHERE r.decision='approved' AND m.status='rendered' AND c.platform='youtube' ORDER BY m.id DESC LIMIT 100");
  json_response(['videos'=>$q->fetchAll(),'uploads_enabled'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['media_job_id']??null,FILTER_VALIDATE_INT);
 $title=trim((string)($d['title']??''));$description=trim((string)($d['description']??''));
 $tags=$d['tags']??[];$ready=$d['ready']??false;
 if(!$id||$id<1||mb_strlen($title)<3||mb_strlen($title)>100||mb_strlen($description)>5000||!is_array($tags)||!array_is_list($tags)||count($tags)>15||!is_bool($ready)||($d['confirmation']??'')!=='SAVE_PRIVATE_YOUTUBE_PREPARATION')json_response(['error'=>'Valid title, tags and explicit confirmation required'],422);
 foreach($tags as $tag){if(!is_string($tag)||mb_strlen(trim($tag))<1||mb_strlen($tag)>30)json_response(['error'=>'Invalid tags'],422);}
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT c.id,c.enabled,c.external_id,CASE WHEN yc.channel_id IS NULL THEN 0 ELSE 1 END AS oauth_connected FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id JOIN channels c ON c.id=p.channel_id JOIN orchestrator_video_final_reviews r ON r.media_job_id=m.id LEFT JOIN youtube_connections yc ON yc.channel_id=c.id AND yc.google_channel_id=c.external_id WHERE m.id=? AND m.status='rendered' AND r.decision='approved' AND c.platform='youtube' FOR UPDATE");
 $q->execute([$id]);$channel=$q->fetch();
 if(!$channel){$pdo->rollBack();json_response(['error'=>'Final-approved YouTube video required'],409);}
 if($ready&&(!(int)$channel['enabled']||!(int)$channel['oauth_connected'])){$pdo->rollBack();json_response(['error'=>'Connect the matching YouTube channel before marking ready'],409);}
 $q=$pdo->prepare("INSERT INTO youtube_publishing_preparations(media_job_id,channel_id,title,description,tags_json,status) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE channel_id=VALUES(channel_id),title=VALUES(title),description=VALUES(description),tags_json=VALUES(tags_json),status=VALUES(status)");
 $q->execute([$id,$channel['id'],$title,$description,json_encode($tags,JSON_THROW_ON_ERROR),$ready?'ready':'draft']);
 $pdo->commit();json_response(['media_job_id'=>$id,'status'=>$ready?'ready':'draft','privacy'=>'private','upload_performed'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
