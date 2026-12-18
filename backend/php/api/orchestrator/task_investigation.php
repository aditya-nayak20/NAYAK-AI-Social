<?php
declare(strict_types=1);
/** Phase 77: read-only stalled task investigation; never resets running tasks. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['task_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid task_id required'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT t.id,t.project_id,t.agent,t.status,t.attempts,t.max_attempts,t.updated_at,t.error_message,p.channel_id,c.name AS channel_name,c.enabled AS channel_enabled,COALESCE(pc.paused,0) AS channel_paused FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id WHERE t.id=?");
 $q->execute([$id]);$t=$q->fetch(PDO::FETCH_ASSOC);
 if(!$t)json_response(['error'=>'Task not found'],404);
 $q=$pdo->prepare('SELECT event_type,detail,created_at FROM orchestrator_events WHERE task_id=? ORDER BY id DESC LIMIT 30');
 $q->execute([$id]);$events=$q->fetchAll(PDO::FETCH_ASSOC);
 $q=$pdo->prepare('SELECT id,agent,status,attempts,updated_at FROM orchestrator_tasks WHERE project_id=? AND id<>? ORDER BY id DESC LIMIT 25');
 $q->execute([(int)$t['project_id'],$id]);$related=$q->fetchAll(PDO::FETCH_ASSOC);
 $updated=strtotime((string)$t['updated_at']);
 $stale=$t['status']==='running'&&$updated!==false&&$updated<time()-1800;
 json_response(['task'=>['id'=>(int)$t['id'],'project_id'=>(int)$t['project_id'],'channel_id'=>$t['channel_id']===null?null:(int)$t['channel_id'],'channel_name'=>$t['channel_name'],'channel_enabled'=>$t['channel_enabled']===null?null:(bool)$t['channel_enabled'],'channel_paused'=>(bool)$t['channel_paused'],'agent'=>$t['agent'],'status'=>$t['status'],'attempts'=>(int)$t['attempts'],'max_attempts'=>(int)$t['max_attempts'],'updated_at'=>$t['updated_at'],'error_message'=>$t['error_message'],'possibly_stalled'=>$stale], 'events'=>$events,'other_project_tasks'=>$related,'manual_retry_eligible'=>$t['status']==='failed'&&(int)$t['attempts']<(int)$t['max_attempts']&&!(bool)$t['channel_paused']&&($t['channel_id']===null||(bool)$t['channel_enabled']), 'automatic_reset'=>false,'note'=>'Inspect logs and any in-flight provider calls before taking action. Running tasks cannot be reset here.']);
}catch(Throwable $e){server_error($e);}
