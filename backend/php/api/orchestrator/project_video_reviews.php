<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['project_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid project_id required'],422);
try{
 $q=db()->prepare("SELECT m.id AS media_job_id,m.status AS render_status,m.output_filename,r.decision,r.notes,r.reviewed_at FROM orchestrator_media_jobs m LEFT JOIN orchestrator_video_final_reviews r ON r.media_job_id=m.id WHERE m.project_id=? AND m.status='rendered' ORDER BY m.id DESC LIMIT 30");
 $q->execute([$id]);
 json_response(['videos'=>$q->fetchAll(),'read_only'=>true,'automatic_publishing'=>false]);
}catch(Throwable $e){server_error($e);}
