<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT);
if (!$id || $id<1) json_response(['error'=>'Invalid task ID'],422);
try {
 $stmt=db()->prepare('SELECT id,project_id,agent,topic,format_type,status,attempts,result_json,error_message,created_at,updated_at FROM orchestrator_tasks WHERE id=?');
 $stmt->execute([$id]);$task=$stmt->fetch();
 if (!$task) json_response(['error'=>'Task not found'],404);
 $task['result']=$task['result_json'] ? json_decode($task['result_json'],true) : null;
 unset($task['result_json']);
 $stmt=db()->prepare('SELECT event_type,detail,created_at FROM orchestrator_events WHERE task_id=? ORDER BY id ASC LIMIT 100');
 $stmt->execute([$id]);
 json_response(['task'=>$task,'events'=>$stmt->fetchAll(),'publishing_enabled'=>false]);
} catch(Throwable $e){server_error($e);}
