<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
require_method('POST');require_write_token();
try{
 $pdo=db();$pdo->beginTransaction();
 $row=$pdo->query("SELECT id,project_id,topic,format_type,interval_hours,next_run_at FROM channel_content_schedules WHERE enabled=1 AND next_run_at<=UTC_TIMESTAMP() ORDER BY next_run_at,id LIMIT 1 FOR UPDATE")->fetch();
 if(!$row){$pdo->commit();json_response(['status'=>'idle','message'=>'No due enabled schedules']);}
 $slot=$row['next_run_at'];$schedule=(int)$row['id'];
 // Existing UNIQUE(schedule_id,slot_at) is the durable idempotency key.
 $existing=$pdo->prepare('SELECT task_id FROM schedule_dispatches WHERE schedule_id=? AND slot_at=?');
 $existing->execute([$schedule,$slot]);$prior=$existing->fetchColumn();
 if($prior!==false){
  $advance=$pdo->prepare('UPDATE channel_content_schedules SET next_run_at=DATE_ADD(next_run_at, INTERVAL ? HOUR) WHERE id=?');
  $advance->execute([(int)$row['interval_hours'],$schedule]);
  $pdo->commit();
  json_response(['status'=>'already_dispatched','task_id'=>(int)$prior,'schedule_id'=>$schedule,'slot_utc'=>$slot,'publishing_enabled'=>false],200);
 }
 assert_channel_queue_capacity($pdo,(int)$row['project_id']);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,'planner',?,?)");
 $stmt->execute([(int)$row['project_id'],$row['topic'],$row['format_type']]);$task=(int)$pdo->lastInsertId();
 $stmt=$pdo->prepare('INSERT INTO schedule_dispatches(schedule_id,slot_at,task_id) VALUES(?,?,?)');$stmt->execute([$schedule,$slot,$task]);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'scheduled','Created by channel content schedule')");$stmt->execute([$task]);
 $stmt=$pdo->prepare('UPDATE channel_content_schedules SET next_run_at=DATE_ADD(next_run_at, INTERVAL ? HOUR) WHERE id=?');
 $stmt->execute([(int)$row['interval_hours'],$schedule]);$pdo->commit();
 json_response(['status'=>'queued','task_id'=>$task,'schedule_id'=>$schedule,'slot_utc'=>$slot,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
