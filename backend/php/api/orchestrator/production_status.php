<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $controls=$pdo->query('SELECT c.id AS channel_id,c.name,c.platform,COALESCE(pc.paused,0) AS paused FROM channels c LEFT JOIN channel_production_controls pc ON pc.channel_id=c.id ORDER BY c.id')->fetchAll();
 $failed=$pdo->query("SELECT q.scene_id,q.attempts,q.error_message,c.name AS channel_name FROM orchestrator_scene_image_queue q JOIN orchestrator_script_scenes s ON s.id=q.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE q.status='failed' ORDER BY q.updated_at DESC LIMIT 50")->fetchAll();
 $workers=$pdo->query('SELECT worker_name,last_started_at,last_finished_at,last_status,detail FROM production_worker_heartbeats ORDER BY worker_name')->fetchAll();
 $stale=$pdo->query("SELECT COUNT(*) FROM orchestrator_scene_image_queue WHERE status='running' AND updated_at < DATE_SUB(NOW(),INTERVAL 20 MINUTE)")->fetchColumn();
 json_response(['channels'=>$controls,'failed_images'=>$failed,'worker_heartbeats'=>$workers,'stale_running_images'=>(int)$stale,'publishing_enabled'=>false]);
}catch(Throwable $e){server_error($e);}
