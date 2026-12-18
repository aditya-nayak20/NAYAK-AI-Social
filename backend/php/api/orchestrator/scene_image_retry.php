<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['scene_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='RETRY_SCENE_IMAGE')json_response(['error'=>'Explicit retry confirmation required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT q.status,q.attempts,s.status AS scene_status,r.status AS script_status FROM orchestrator_scene_image_queue q JOIN orchestrator_script_scenes s ON s.id=q.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN orchestrator_quality_reviews r ON r.task_id=t.id WHERE q.scene_id=? FOR UPDATE");
 $q->execute([$id]);$row=$q->fetch();
 if(!$row||$row['status']!=='failed'||(int)$row['attempts']>=3||$row['scene_status']!=='approved'||$row['script_status']!=='approved'){$pdo->rollBack();json_response(['error'=>'Retry unavailable: check approval, failed state and max 3 attempts'],409);}
 $q=$pdo->prepare('SELECT status FROM orchestrator_scene_images WHERE scene_id=?');$q->execute([$id]);
 if($q->fetch()){$pdo->rollBack();json_response(['error'=>'Image reservation still exists; inspect manually'],409);}
 $q=$pdo->prepare("UPDATE orchestrator_scene_image_queue SET status='queued',error_message=NULL WHERE scene_id=? AND status='failed'");$q->execute([$id]);
 $pdo->commit();json_response(['scene_id'=>$id,'status'=>'queued','attempts_used'=>(int)$row['attempts'],'max_attempts'=>3,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
