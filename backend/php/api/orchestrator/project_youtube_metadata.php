<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['project_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid project_id required'],422);
try{
 $q=db()->prepare("SELECT m.id AS media_job_id,p.title AS project_title,c.name AS channel_name,c.platform,c.enabled,yp.title,yp.description,yp.tags_json,yp.status,CASE WHEN yc.channel_id IS NULL THEN 0 ELSE 1 END AS oauth_connected FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id JOIN orchestrator_video_final_reviews r ON r.media_job_id=m.id JOIN channels c ON c.id=p.channel_id LEFT JOIN youtube_publishing_preparations yp ON yp.media_job_id=m.id LEFT JOIN youtube_connections yc ON yc.channel_id=c.id AND yc.google_channel_id=c.external_id WHERE m.project_id=? AND m.status='rendered' AND r.decision='approved' AND c.platform='youtube' ORDER BY m.id DESC LIMIT 30");
 $q->execute([$id]);json_response(['videos'=>$q->fetchAll(),'automatic_upload'=>false]);
}catch(Throwable $e){server_error($e);}
