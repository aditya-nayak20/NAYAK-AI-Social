<?php
declare(strict_types=1);
/** Phase 111: bounded, read-only per-channel audit coverage and consistency summary. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
if($limit===false||$limit<1||$limit>500)json_response(['error'=>'limit must be 1-500 per review stage'],422);
try{
 $pdo=db();$channels=[];
 $q=$pdo->query('SELECT id,name FROM channels ORDER BY id ASC LIMIT 200');
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $channel){$id=(int)$channel['id'];$channels[$id]=['channel_id'=>$id,'channel_name'=>$channel['name'],'reviewed'=>['scripts'=>0,'scenes'=>0,'images'=>0,'videos'=>0],'issues'=>['scripts'=>0,'scenes'=>0,'images'=>0,'videos'=>0]];}
 $queries=[
  'scripts'=>"SELECT p.channel_id AS channel_id,qr.status AS decision,COUNT(e.id) AS audit_count,COALESCE(SUM(CASE WHEN e.event_type=CONCAT('quality_',qr.status) THEN 1 ELSE 0 END),0) AS matching_count FROM orchestrator_quality_reviews qr JOIN orchestrator_tasks t ON t.id=qr.task_id JOIN projects p ON p.id=t.project_id LEFT JOIN orchestrator_events e ON e.task_id=t.id AND e.event_type IN ('quality_approved','quality_rejected') WHERE t.agent='script' AND qr.status IN ('approved','rejected') GROUP BY t.id,p.channel_id,qr.status ORDER BY t.id DESC LIMIT ",
  'scenes'=>"SELECT p.channel_id AS channel_id,s.status AS decision,COUNT(a.id) AS audit_count,COALESCE(SUM(CASE WHEN a.decision=s.status THEN 1 ELSE 0 END),0) AS matching_count FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN orchestrator_visual_review_audit a ON a.scene_id=s.id AND a.review_kind='scene' WHERE s.status IN ('approved','rejected') GROUP BY s.id,p.channel_id,s.status ORDER BY s.id DESC LIMIT ",
  'images'=>"SELECT p.channel_id AS channel_id,i.status AS decision,COUNT(a.id) AS audit_count,COALESCE(SUM(CASE WHEN a.decision='approved' THEN 1 ELSE 0 END),0) AS matching_count FROM orchestrator_scene_images i JOIN orchestrator_script_scenes s ON s.id=i.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN orchestrator_visual_review_audit a ON a.scene_id=s.id AND a.review_kind='image' WHERE i.status='approved' GROUP BY s.id,p.channel_id,i.status ORDER BY s.id DESC LIMIT ",
  'videos'=>"SELECT p.channel_id AS channel_id,r.decision,1 AS audit_count,CASE WHEN r.reviewed_at IS NOT NULL AND m.status='rendered' THEN 1 ELSE 0 END AS matching_count FROM orchestrator_video_final_reviews r JOIN orchestrator_media_jobs m ON m.id=r.media_job_id JOIN projects p ON p.id=m.project_id ORDER BY r.media_job_id DESC LIMIT "
 ];
 $unassigned=['reviewed'=>['scripts'=>0,'scenes'=>0,'images'=>0,'videos'=>0],'issues'=>['scripts'=>0,'scenes'=>0,'images'=>0,'videos'=>0]];
 foreach($queries as $stage=>$sql){
  $rows=$pdo->query($sql.(int)$limit)->fetchAll(PDO::FETCH_ASSOC);
  foreach($rows as $row){
   $id=(int)($row['channel_id']??0);
   if($id!==0&&!isset($channels[$id]))continue;
   $target=&$unassigned;
   if($id!==0)$target=&$channels[$id];
   $target['reviewed'][$stage]++;
   if((int)$row['audit_count']!==1||(int)$row['matching_count']!==1)$target['issues'][$stage]++;
   unset($target);
  }
 }
 $summary=['reviewed'=>0,'issues'=>0];
 foreach($channels as &$channel){$channel['total_reviewed']=array_sum($channel['reviewed']);$channel['total_issues']=array_sum($channel['issues']);$channel['status']=$channel['total_issues']>0?'needs_attention':($channel['total_reviewed']>0?'no_issues_in_sample':'no_sample');$summary['reviewed']+=$channel['total_reviewed'];$summary['issues']+=$channel['total_issues'];}unset($channel);
 $summary['reviewed']+=array_sum($unassigned['reviewed']);$summary['issues']+=array_sum($unassigned['issues']);
 json_response(['channels'=>array_values($channels),'unassigned'=>$unassigned,'summary'=>$summary,'per_stage_limit'=>$limit,'read_only'=>true,'sampled'=>true,'note'=>'Per-stage latest-N sample across all channels; not full review coverage. Historical scene/image decisions before Phase 108 may appear missing. No score or completeness certification.']);
}catch(Throwable $e){server_error($e);}
