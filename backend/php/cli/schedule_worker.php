<?php
declare(strict_types=1);
/**
 * Windows Task Scheduler worker: queues Planner tasks only.
 * CLI-only; no HTTP endpoint, no AI calls, no publishing.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/channel_queue_capacity.php';
require_once __DIR__ . '/../services/worker_heartbeat.php';
date_default_timezone_set('UTC');
$root=dirname(__DIR__,3);
$lockPath=sys_get_temp_dir().DIRECTORY_SEPARATOR.'nayak_ai_social_schedule_worker.lock';
$lock=fopen($lockPath,'c');
if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) {
 fwrite(STDERR,"Another scheduler worker is running.\n");exit(0);
}
$limit=10;
$queued=0;
worker_heartbeat('schedule','running','Worker pass started');
try {
 $pdo=db();
 // MySQL connection uses UTC so UTC_TIMESTAMP and DATETIME slot comparisons agree.
 $pdo->exec("SET time_zone = '+00:00'");
 for ($i=0;$i<$limit;$i++) {
  $pdo->beginTransaction();
  try {
   $row=$pdo->query("SELECT id,project_id,topic,format_type,interval_hours,next_run_at FROM channel_content_schedules WHERE enabled=1 AND next_run_at<=UTC_TIMESTAMP() ORDER BY next_run_at,id LIMIT 1 FOR UPDATE")->fetch();
   if (!$row) { $pdo->commit();break; }
   $schedule=(int)$row['id'];
   $slot=$row['next_run_at'];
   // Existing UNIQUE(schedule_id,slot_at) is the durable idempotency key.
   $existing=$pdo->prepare('SELECT task_id FROM schedule_dispatches WHERE schedule_id=? AND slot_at=?');
   $existing->execute([$schedule,$slot]);
   if($existing->fetchColumn()!==false){
    $advance=$pdo->prepare('UPDATE channel_content_schedules SET next_run_at=DATE_ADD(next_run_at, INTERVAL ? HOUR) WHERE id=?');
    $advance->execute([(int)$row['interval_hours'],$schedule]);
    $pdo->commit();continue;
   }
   assert_channel_queue_capacity($pdo,(int)$row['project_id']);
   $insert=$pdo->prepare("INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,'planner',?,?)");
   $insert->execute([(int)$row['project_id'],$row['topic'],$row['format_type']]);
   $task=(int)$pdo->lastInsertId();
   $dispatch=$pdo->prepare('INSERT INTO schedule_dispatches(schedule_id,slot_at,task_id) VALUES(?,?,?)');
   $dispatch->execute([$schedule,$slot,$task]);
   $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'scheduled','Windows scheduler queued Planner task')");
   $event->execute([$task]);
   $advance=$pdo->prepare('UPDATE channel_content_schedules SET next_run_at=DATE_ADD(next_run_at, INTERVAL ? HOUR) WHERE id=?');
   $advance->execute([(int)$row['interval_hours'],$schedule]);
   $pdo->commit();
   $queued++;
   echo "Queued task #$task from schedule #$schedule (slot $slot UTC)\n";
  } catch(Throwable $e) {
   if($pdo->inTransaction())$pdo->rollBack();
   throw $e;
  }
 }
 worker_heartbeat('schedule',$queued>0?'completed':'idle','Processed '. $queued .' tasks');
 echo "Completed. Queued: $queued; per-run cap: $limit. No publishing.\n";
} catch(Throwable $e) {
 worker_heartbeat('schedule','failed','Worker failed; inspect local logs');
 error_log('[NAYAK scheduler] '.$e->getMessage());
 fwrite(STDERR,"Scheduler failed; check PHP error log.\n");
 exit(1);
} finally {
 flock($lock,LOCK_UN);fclose($lock);
}
