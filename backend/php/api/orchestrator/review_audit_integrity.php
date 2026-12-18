<?php
declare(strict_types=1);
/** Phase 109: read-only review integrity diagnostics, no repairs. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
$projectRaw=$_GET['project_id']??null;
$projectId=$projectRaw===null||$projectRaw===''?null:filter_var($projectRaw,FILTER_VALIDATE_INT);
if($limit===false||$limit<1||$limit>500||($projectId!==null&&($projectId===false||$projectId<1)))json_response(['error'=>'limit must be 1-500; project_id must be positive'],422);
try{
 $pdo=db();$issues=[];$counts=['script'=>0,'scene'=>0,'image'=>0,'video'=>0];
 $scan=function(string $sql,array $params)use($pdo):array{$q=$pdo->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);};
 $scope=$projectId===null?'':' AND p.id=?';
 $args=$projectId===null?[]:[$projectId];
 $max=(int)$limit;
 $scripts=$scan("SELECT t.id AS item_id,qr.status,COUNT(e.id) AS audit_count,SUM(CASE WHEN e.event_type=CONCAT('quality_',qr.status) THEN 1 ELSE 0 END) AS matching_count FROM orchestrator_quality_reviews qr JOIN orchestrator_tasks t ON t.id=qr.task_id JOIN projects p ON p.id=t.project_id LEFT JOIN orchestrator_events e ON e.task_id=t.id AND e.event_type IN ('quality_approved','quality_rejected') WHERE t.agent='script' AND qr.status IN ('approved','rejected')".$scope." GROUP BY t.id,qr.status ORDER BY t.id DESC LIMIT ".$max,$args);
 foreach($scripts as $r){$counts['script']++;$n=(int)$r['audit_count'];$match=(int)$r['matching_count'];if($n!==1||$match!==1)$issues[]=['kind'=>'script','item_id'=>(int)$r['item_id'],'code'=>$n===0?'missing_decision_event':($n>1?'duplicate_decision_events':'decision_status_mismatch'),'audit_count'=>$n,'status'=>$r['status']];}
 $visual=function(string $kind,string $sql)use($scan,$scope,$args,$max,&$counts,&$issues):void{
  foreach($scan($sql.$scope." GROUP BY s.id,s.status ORDER BY s.id DESC LIMIT ".$max,$args) as $r){
   $counts[$kind]++;$n=(int)$r['audit_count'];$match=(int)$r['matching_count'];
   if($n!==1||$match!==1)$issues[]=['kind'=>$kind,'item_id'=>(int)$r['item_id'],'code'=>$n===0?'missing_visual_audit':($n>1?'duplicate_visual_audit':'visual_decision_mismatch'),'audit_count'=>$n,'status'=>$r['status']];
  }
 };
 $visual('scene',"SELECT s.id AS item_id,s.status,COUNT(a.id) AS audit_count,SUM(CASE WHEN a.decision=s.status THEN 1 ELSE 0 END) AS matching_count FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN orchestrator_visual_review_audit a ON a.scene_id=s.id AND a.review_kind='scene' WHERE s.status IN ('approved','rejected')");
 $visual('image',"SELECT s.id AS item_id,i.status,COUNT(a.id) AS audit_count,SUM(CASE WHEN a.decision='approved' THEN 1 ELSE 0 END) AS matching_count FROM orchestrator_scene_images i JOIN orchestrator_script_scenes s ON s.id=i.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN projects p ON p.id=t.project_id LEFT JOIN orchestrator_visual_review_audit a ON a.scene_id=s.id AND a.review_kind='image' WHERE i.status='approved'");
 $videos=$scan("SELECT r.media_job_id AS item_id,r.decision,r.reviewed_at,m.status AS media_status FROM orchestrator_video_final_reviews r JOIN orchestrator_media_jobs m ON m.id=r.media_job_id JOIN projects p ON p.id=m.project_id WHERE 1=1".$scope." ORDER BY r.media_job_id DESC LIMIT ".$max,$args);
 foreach($videos as $r){$counts['video']++;if($r['reviewed_at']===null||$r['media_status']!=='rendered')$issues[]=['kind'=>'video','item_id'=>(int)$r['item_id'],'code'=>$r['reviewed_at']===null?'missing_review_timestamp':'reviewed_media_not_rendered','status'=>$r['decision']];}
 json_response(['issues'=>$issues,'issue_count'=>count($issues),'scanned'=>$counts,'per_stage_limit'=>$max,'project_id'=>$projectId,'read_only'=>true,'repairs_performed'=>false,'caveats'=>['Legacy scene/image approvals predate Phase 108 and can be flagged as missing; no reliable backfill exists.','Scan is bounded to latest records per stage, not an exhaustive integrity proof.','No cryptographic tamper detection or reviewer identity verification.']]);
}catch(Throwable $e){server_error($e);}
