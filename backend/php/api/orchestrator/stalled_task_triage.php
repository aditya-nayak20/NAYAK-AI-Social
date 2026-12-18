<?php
declare(strict_types=1);
/** Phase 88: human-only stalled task triage, never resets or requeues tasks. */
require_once __DIR__.'/../../config/bootstrap.php';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_method('GET');require_local_request();
  $q=$pdo->query("SELECT t.id AS task_id,t.project_id,t.agent,t.status,t.attempts,t.max_attempts,t.updated_at,p.channel_id,c.name AS channel_name,tri.decision,tri.notes,tri.reviewed_at, TIMESTAMPDIFF(MINUTE,t.updated_at,UTC_TIMESTAMP()) AS age_minutes FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN orchestrator_stalled_task_triage tri ON tri.task_id=t.id WHERE t.status='running' AND t.updated_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 MINUTE) ORDER BY t.updated_at ASC LIMIT 100");
  json_response(['tasks'=>$q->fetchAll(PDO::FETCH_ASSOC),'automatic_reset'=>false,'note'=>'A stale timestamp is not proof that the worker stopped. Check process, provider calls and logs before any recovery.']);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
 $decision=(string)($d['decision']??'');$notes=trim((string)($d['notes']??''));
 if(!$id||$id<1||!in_array($decision,['investigating','external_effects_checked','do_not_retry'],true)||mb_strlen($notes)<10||mb_strlen($notes)>1000||($d['confirmation']??'')!=='RECORD_STALLED_TASK_TRIAGE')json_response(['error'=>'Valid task, decision, detailed notes and explicit confirmation required'],422);
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT id,status,updated_at FROM orchestrator_tasks WHERE id=? FOR UPDATE');
 $q->execute([$id]);$task=$q->fetch(PDO::FETCH_ASSOC);
 if(!$task){$pdo->rollBack();json_response(['error'=>'Task not found'],404);}
 if($task['status']!=='running'){$pdo->rollBack();json_response(['error'=>'Only running tasks can be triaged here'],409);}
 $q=$pdo->prepare("INSERT INTO orchestrator_stalled_task_triage(task_id,decision,notes) VALUES(?,?,?) ON DUPLICATE KEY UPDATE decision=VALUES(decision),notes=VALUES(notes),reviewed_at=CURRENT_TIMESTAMP");
 $q->execute([$id,$decision,$notes]);
 $pdo->commit();
 json_response(['task_id'=>$id,'decision'=>$decision,'recorded'=>true,'task_status_unchanged'=>'running','automatic_retry'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
