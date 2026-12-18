<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
require_method('POST');require_write_token();$data=request_json();
$id=filter_var($data['task_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($data['confirmation']??'')!=='RETRY_FAILED_PIPELINE_TASK')json_response(['error'=>'Explicit failed task confirmation required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT t.id,t.status,t.attempts,t.max_attempts,t.project_id,p.channel_id,c.enabled AS channel_enabled,COALESCE(pc.paused,0) AS paused FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id WHERE t.id=? FOR UPDATE");
 $q->execute([$id]);$task=$q->fetch();
 if(!$task){$pdo->rollBack();json_response(['error'=>'Task not found'],404);}
 if($task['status']!=='failed'||(int)$task['attempts']>=(int)$task['max_attempts']||(int)$task['paused']===1||($task['channel_id']!==null&&(int)$task['channel_enabled']!==1)){$pdo->rollBack();json_response(['error'=>'Only failed tasks below retry limit on active channels may be retried'],409);}
 assert_channel_queue_capacity($pdo,(int)$task['project_id']);
 $q=$pdo->prepare("UPDATE orchestrator_tasks SET status='queued',error_message=NULL WHERE id=? AND status='failed'");$q->execute([$id]);
 if($q->rowCount()!==1){$pdo->rollBack();json_response(['error'=>'Task changed during retry'],409);}
 $q=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'manual_retry','Operator explicitly retried failed task from pipeline recovery dashboard')");
 $q->execute([$id]);$pdo->commit();
 json_response(['task_id'=>$id,'status'=>'queued','remaining_attempts'=>(int)$task['max_attempts']-(int)$task['attempts'],'automatic_publishing'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
