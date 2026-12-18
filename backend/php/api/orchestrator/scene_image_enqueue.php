<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['scene_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='QUEUE_SCENE_IMAGE')json_response(['error'=>'Explicit scene queue confirmation required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT s.id FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN orchestrator_quality_reviews q ON q.task_id=t.id WHERE s.id=? AND s.status='approved' AND q.status='approved' FOR UPDATE");
 $q->execute([$id]);if(!$q->fetch()){$pdo->rollBack();json_response(['error'=>'Approved script and scene required'],409);}
 $q=$pdo->prepare('SELECT scene_id FROM orchestrator_scene_images WHERE scene_id=?');$q->execute([$id]);
 if($q->fetch()){$pdo->rollBack();json_response(['error'=>'Image already exists or is generating'],409);}
 $q=$pdo->prepare('SELECT status FROM orchestrator_scene_image_queue WHERE scene_id=? FOR UPDATE');$q->execute([$id]);$status=$q->fetchColumn();
 if($status!==false){$pdo->rollBack();json_response(['error'=>'Scene already queued or processed; inspect queue'],409);}
 $q=$pdo->prepare("INSERT INTO orchestrator_scene_image_queue(scene_id,status) VALUES(?,'queued')");$q->execute([$id]);
 $pdo->commit();json_response(['scene_id'=>$id,'status'=>'queued','publishing_enabled'=>false],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
