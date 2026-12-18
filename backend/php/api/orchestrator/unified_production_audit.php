<?php
declare(strict_types=1);
/** Phase 107: unified read-only review decision history across production stages. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
$raw=$_GET['project_id']??null;
$projectId=$raw===null||$raw===''?null:filter_var($raw,FILTER_VALIDATE_INT);
$kind=$_GET['kind']??'all';
if($limit===false||$limit<1||$limit>100||($projectId!==null&&($projectId===false||$projectId<1))||!in_array($kind,['all','scripts','scenes','images','videos'],true))json_response(['error'=>'Invalid limit, project_id or kind'],422);
try{
 $pdo=db();$rows=[];
 $add=function(string $sql,string $stage)use($pdo,$projectId,$limit,&$rows):void{
  if($projectId!==null)$sql.=' AND p.id=?';
  $sql.=' ORDER BY event_time DESC LIMIT '.(int)$limit;
  $q=$pdo->prepare($sql);$q->execute($projectId===null?[]:[$projectId]);
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){$row['stage']=$stage;$rows[]=$row;}
 };
 if($kind==='all'||$kind==='scripts'){
  $add("SELECT e.id AS record_id,e.task_id AS item_id,p.id AS project_id,p.title AS project_title,c.name AS channel_name,CASE WHEN e.event_type='quality_approved' THEN 'approved' ELSE 'rejected' END AS decision,e.detail AS notes,e.created_at AS event_time FROM orchestrator_events e JOIN orchestrator_tasks t ON t.id=e.task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE t.agent='script' AND e.event_type IN ('quality_approved','quality_rejected')",'scripts');
 }
 if($kind==='all'||$kind==='scenes'){
  $add("SELECT s.id AS record_id,s.id AS item_id,p.id AS project_id,p.title AS project_title,c.name AS channel_name,s.status AS decision,NULL AS notes,s.created_at AS event_time FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE s.status IN ('approved','rejected')",'scenes');
 }
 if($kind==='all'||$kind==='images'){
  $add("SELECT i.scene_id AS record_id,i.scene_id AS item_id,p.id AS project_id,p.title AS project_title,c.name AS channel_name,i.status AS decision,NULL AS notes,i.updated_at AS event_time FROM orchestrator_scene_images i JOIN orchestrator_script_scenes s ON s.id=i.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE i.status='approved'",'images');
 }
 if($kind==='all'||$kind==='videos'){
  $add("SELECT r.media_job_id AS record_id,r.media_job_id AS item_id,p.id AS project_id,p.title AS project_title,c.name AS channel_name,r.decision,r.notes,r.reviewed_at AS event_time FROM orchestrator_video_final_reviews r JOIN orchestrator_media_jobs m ON m.id=r.media_job_id JOIN projects p ON p.id=m.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE r.decision IN ('approved','rejected')",'videos');
 }
 foreach($rows as &$row){
  if($row['stage']==='scripts'){
   $decoded=json_decode((string)$row['notes'],true);
   $row['notes']=is_array($decoded)&&($decoded['source']??null)==='script_review_center'?(string)($decoded['notes']??''):null;
  }
  if(in_array($row['stage'],['scenes','images'],true))$row['time_is_decision_time']=false;
  else $row['time_is_decision_time']=true;
 }unset($row);
 usort($rows,static fn($a,$b)=>strcmp((string)$b['event_time'],(string)$a['event_time']));
 $rows=array_slice($rows,0,$limit);
 json_response(['events'=>$rows,'returned_count'=>count($rows),'limit'=>$limit,'project_id'=>$projectId,'kind'=>$kind,'read_only'=>true,'note'=>'Scene/image timestamps reflect scene creation, not review time; their current status is not a historical decision log. Reviewer identity is unavailable.']);
}catch(Throwable $e){server_error($e);}
