<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$id=filter_var($_GET['project_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1)json_response(['error'=>'Valid project_id required'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT p.id,p.title,p.channel_id,c.name AS channel_name,c.enabled FROM projects p LEFT JOIN channels c ON c.id=p.channel_id WHERE p.id=?");
 $q->execute([$id]);$project=$q->fetch();
 if(!$project)json_response(['error'=>'Project not found'],404);
 $q=$pdo->prepare("SELECT id,agent,status,updated_at FROM orchestrator_tasks WHERE project_id=? ORDER BY id DESC LIMIT 100");
 $q->execute([$id]);$tasks=$q->fetchAll();$byAgent=[];
 foreach($tasks as $t)if(!isset($byAgent[$t['agent']]))$byAgent[$t['agent']]=$t;
 $script=$byAgent['script']??null;$scriptId=$script?(int)$script['id']:null;
 $quality=null;$scenes=[];
 if($scriptId){
  $q=$pdo->prepare("SELECT status FROM orchestrator_quality_reviews WHERE task_id=?");$q->execute([$scriptId]);$quality=$q->fetchColumn()?:null;
  $q=$pdo->prepare("SELECT s.id,s.scene_number,s.status,i.status AS image_status,iq.status AS queue_status FROM orchestrator_script_scenes s LEFT JOIN orchestrator_scene_images i ON i.scene_id=s.id LEFT JOIN orchestrator_scene_image_queue iq ON iq.scene_id=s.id WHERE s.script_task_id=? ORDER BY s.scene_number");
  $q->execute([$scriptId]);$scenes=$q->fetchAll();
 }
 $q=$pdo->prepare("SELECT id,status,output_filename FROM orchestrator_media_jobs WHERE project_id=? ORDER BY id DESC LIMIT 20");
 $q->execute([$id]);$media=$q->fetchAll();
 $steps=[];
 $steps[]=['name'=>'Planner draft','state'=>isset($byAgent['planner'])?'present':'missing'];
 $steps[]=['name'=>'Script draft','state'=>$script?$script['status']:'missing'];
 $steps[]=['name'=>'Script human quality approval','state'=>$quality??'missing'];
 $steps[]=['name'=>'Scene planning','state'=>!$scenes?'missing':(count(array_filter($scenes,fn($s)=>$s['status']!=='approved'))?'needs_review':'approved')];
 $steps[]=['name'=>'Scene images','state'=>!$scenes?'missing':(count(array_filter($scenes,fn($s)=>$s['image_status']!=='approved'))?'needs_review':'approved')];
 $steps[]=['name'=>'Media job','state'=>$media?$media[0]['status']:'missing'];
 json_response(['project'=>$project,'latest_agent_tasks'=>$byAgent,'script_task_id'=>$scriptId,'scenes'=>$scenes,'media_jobs'=>$media,'steps'=>$steps,'read_only'=>true,'automatic_publishing'=>false,'note'=>'Guided project snapshot only. Approval, image generation, rendering and upload remain separate gated actions.']);
}catch(Throwable $e){server_error($e);}
