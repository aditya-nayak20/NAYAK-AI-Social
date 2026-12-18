<?php
declare(strict_types=1);
/** Phase 101: consolidated read-only human approval inbox. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
if($limit===false||$limit<1||$limit>100)json_response(['error'=>'limit must be 1-100'],422);
try{
 $pdo=db();
 $sections=[
  'scripts'=>["SELECT qr.task_id AS item_id,p.id AS project_id,p.channel_id,c.name AS channel_name,p.title AS project_title,qr.status AS review_status,qr.checked_at AS submitted_at FROM orchestrator_quality_reviews qr JOIN orchestrator_tasks t ON t.id=qr.task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE t.agent='script' AND qr.status='needs_review' ORDER BY qr.checked_at DESC LIMIT ".$limit],
  'scenes'=>["SELECT s.id AS item_id,p.id AS project_id,p.channel_id,c.name AS channel_name,p.title AS project_title,s.status AS review_status,s.created_at AS submitted_at FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE s.status='pending_review' ORDER BY s.created_at DESC LIMIT ".$limit],
  'images'=>["SELECT si.scene_id AS item_id,p.id AS project_id,p.channel_id,c.name AS channel_name,p.title AS project_title,si.status AS review_status,si.updated_at AS submitted_at FROM orchestrator_scene_images si JOIN orchestrator_script_scenes s ON s.id=si.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE si.status='generated' ORDER BY si.updated_at DESC LIMIT ".$limit],
  'videos'=>["SELECT m.id AS item_id,p.id AS project_id,p.channel_id,c.name AS channel_name,p.title AS project_title,m.status AS review_status,m.updated_at AS submitted_at FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN orchestrator_video_final_reviews vr ON vr.media_job_id=m.id WHERE m.status='rendered' AND vr.media_job_id IS NULL ORDER BY m.updated_at DESC LIMIT ".$limit]
 ];
 $out=[];$counts=[];
 foreach($sections as $name=>$definition){$out[$name]=$pdo->query($definition[0])->fetchAll(PDO::FETCH_ASSOC);$counts[$name]=count($out[$name]);}
 json_response(['pending'=>$out,'counts_returned'=>$counts,'per_section_limit'=>$limit,'read_only'=>true,'automatic_approval'=>false,'publishing_enabled'=>false,'note'=>'Counts are capped by limit. Generated images are awaiting human approval; rendered videos without final review require human decision. No approval is performed by this endpoint.']);
}catch(Throwable $e){server_error($e);}
