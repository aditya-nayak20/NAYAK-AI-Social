<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try {
 $pdo=db();
 $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
 if(isset($_GET['channel_id'])&&(!$channel||$channel<1))json_response(['error'=>'Invalid channel filter'],422);
 $sql="SELECT c.id AS channel_id,c.name AS channel_name,c.platform,c.enabled,
 (SELECT COUNT(*) FROM projects p WHERE p.channel_id=c.id) AS projects,
 (SELECT COUNT(*) FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND t.status='queued') AS tasks_queued,
 (SELECT COUNT(*) FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND t.status='failed') AS tasks_failed,
 (SELECT COUNT(*) FROM orchestrator_quality_reviews q JOIN orchestrator_tasks t ON t.id=q.task_id JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND q.status='needs_review') AS quality_pending,
 (SELECT COUNT(*) FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND s.status='pending_review') AS scenes_pending,
 (SELECT COUNT(*) FROM orchestrator_scene_image_queue iq JOIN orchestrator_script_scenes s ON s.id=iq.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND iq.status='queued') AS images_queued,
 (SELECT COUNT(*) FROM orchestrator_scene_image_queue iq JOIN orchestrator_script_scenes s ON s.id=iq.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND iq.status='failed') AS images_failed,
 (SELECT COUNT(*) FROM orchestrator_scene_images i JOIN orchestrator_script_scenes s ON s.id=i.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id WHERE p.channel_id=c.id AND i.status='generated') AS images_pending_review,
 (SELECT COUNT(*) FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id WHERE p.channel_id=c.id AND m.status='pending_review') AS media_pending,
 (SELECT COUNT(*) FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id WHERE p.channel_id=c.id AND m.status='approved') AS media_ready,
 (SELECT COUNT(*) FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id WHERE p.channel_id=c.id AND m.status='rendered') AS videos_rendered,
 (SELECT COUNT(*) FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id WHERE p.channel_id=c.id AND m.status='failed') AS renders_failed
 FROM channels c";
 if($channel){$sql.=' WHERE c.id=?';}
 $sql.=' ORDER BY c.id';
 $stmt=$pdo->prepare($sql);$stmt->execute($channel?[$channel]:[]);
 $rows=$stmt->fetchAll();
 $totals=[];
 foreach($rows as $row){foreach($row as $key=>$value){if(in_array($key,['channel_id','channel_name','platform','enabled'],true))continue;$totals[$key]=($totals[$key]??0)+(int)$value;}}
 $unassigned=$pdo->query('SELECT COUNT(*) FROM projects WHERE channel_id IS NULL')->fetchColumn();
 json_response(['channels'=>$rows,'totals'=>$totals,'unassigned_projects'=>(int)$unassigned,'publishing_enabled'=>false,'note'=>'Read-only snapshot; no automatic publishing or render actions.']);
}catch(Throwable $e){server_error($e);}
