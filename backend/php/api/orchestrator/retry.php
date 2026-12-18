<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
require_method('POST');
require_write_token();
$body=request_json();
$id=filter_var($body['task_id']??null,FILTER_VALIDATE_INT);
if (!$id || $id<1 || ($body['confirmation']??'')!=='RETRY_TASK') json_response(['error'=>'Explicit retry confirmation required'],422);
try {
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare('SELECT id,project_id,status,attempts,max_attempts FROM orchestrator_tasks WHERE id=? FOR UPDATE');
 $stmt->execute([$id]);$task=$stmt->fetch();
 if (!$task){$pdo->rollBack();json_response(['error'=>'Task not found'],404);}
 if ($task['status']!=='failed'){$pdo->rollBack();json_response(['error'=>'Only failed tasks can be retried'],409);}
 if ((int)$task['attempts'] >= (int)$task['max_attempts']){$pdo->rollBack();json_response(['error'=>'Retry limit reached; inspect failure before creating a new task'],409);}
 assert_channel_queue_capacity($pdo,(int)$task['project_id']);
 $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='queued',error_message=NULL WHERE id=? AND status='failed'");
 $stmt->execute([$id]);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'manual_retry','Manually requeued after failure')");
 $stmt->execute([$id]);$pdo->commit();
 json_response(['task_id'=>(int)$id,'status'=>'queued','attempts_used'=>(int)$task['attempts'],'max_attempts'=>(int)$task['max_attempts']]);
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
