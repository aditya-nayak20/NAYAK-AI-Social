<?php
declare(strict_types=1);
/**
 * Phase 89: explicit quarantine of investigated stale tasks.
 * Never queues/restarts a task. Exhausts retry budget to block normal retry.
 * Operator must independently verify the worker and provider call have stopped.
 */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();
try{
 $d=request_json();$id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
 $notes=trim((string)($d['notes']??''));
 if(!$id||$id<1||mb_strlen($notes)<20||mb_strlen($notes)>1000
   ||($d['confirmation']??'')!=='QUARANTINE_STALLED_TASK'
   ||($d['worker_stopped_confirmed']??false)!==true
   ||($d['external_call_stopped_confirmed']??false)!==true)
  json_response(['error'=>'Task ID, detailed notes and both explicit shutdown confirmations required'],422);
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT t.id,t.status,t.updated_at,t.attempts,t.max_attempts,tri.decision FROM orchestrator_tasks t JOIN orchestrator_stalled_task_triage tri ON tri.task_id=t.id WHERE t.id=? FOR UPDATE");
 $q->execute([$id]);$task=$q->fetch(PDO::FETCH_ASSOC);
 if(!$task){$pdo->rollBack();json_response(['error'=>'Task or triage record not found'],404);}
 if($task['status']!=='running'||$task['decision']!=='do_not_retry'){
  $pdo->rollBack();json_response(['error'=>'Running task with do_not_retry triage required'],409);
 }
 // MySQL-side threshold avoids relying on PHP/DB timezone settings.
 $age=$pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE,updated_at,UTC_TIMESTAMP()) FROM orchestrator_tasks WHERE id=?');
 $age->execute([$id]);if((int)$age->fetchColumn()<30){
  $pdo->rollBack();json_response(['error'=>'Task is no longer at least 30 minutes old'],409);
 }
 $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='failed',attempts=max_attempts,execution_token=NULL,error_message='Quarantined after operator investigation; do not retry' WHERE id=? AND status='running' AND updated_at=?");
 $stmt->execute([$id,$task['updated_at']]);
 if($stmt->rowCount()!==1){$pdo->rollBack();json_response(['error'=>'Task changed during investigation'],409);}
 $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'failed',?)");
 $event->execute([$id,'Operator quarantined stale task after confirming worker and external call stopped. Notes: '.mb_substr($notes,0,700)]);
 $pdo->commit();
 json_response(['task_id'=>$id,'status'=>'failed','quarantined'=>true,'retry_exhausted'=>true,'automatic_restart'=>false,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
