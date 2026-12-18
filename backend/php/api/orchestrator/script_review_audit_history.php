<?php
declare(strict_types=1);
/** Phase 106: read-only script quality decision audit. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
$projectRaw=$_GET['project_id']??null;
$projectId=$projectRaw===null||$projectRaw===''?null:filter_var($projectRaw,FILTER_VALIDATE_INT);
if($limit===false||$limit<1||$limit>100||($projectId!==null&&($projectId===false||$projectId<1)))json_response(['error'=>'limit must be 1-100 and project_id must be positive'],422);
try{
 $sql="SELECT e.id AS event_id,e.task_id,t.project_id,p.title AS project_title,p.channel_id,c.name AS channel_name,e.event_type,e.detail,e.created_at,qr.status AS current_quality_status,qr.reviewed_at FROM orchestrator_events e JOIN orchestrator_tasks t ON t.id=e.task_id JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN orchestrator_quality_reviews qr ON qr.task_id=t.id WHERE t.agent='script' AND e.event_type IN ('quality_approved','quality_rejected')";
 $params=[];
 if($projectId!==null){$sql.=' AND t.project_id=?';$params[]=$projectId;}
 $sql.=' ORDER BY e.id DESC LIMIT '.(int)$limit;
 $q=db()->prepare($sql);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as &$row){
  $decoded=json_decode((string)$row['detail'],true);
  $row['review_notes']=is_array($decoded)&&($decoded['source']??null)==='script_review_center'?(string)($decoded['notes']??''):null;
  $row['record_source']=is_array($decoded)&&($decoded['source']??null)==='script_review_center'?'script_review_center':'legacy_or_other';
  unset($row['detail']);
 }unset($row);
 json_response(['events'=>$rows,'returned_count'=>count($rows),'limit'=>$limit,'project_id'=>$projectId,'read_only'=>true,'note'=>'Events are historical decisions; current status may differ. Legacy events may not contain reviewer notes or identities.']);
}catch(Throwable $e){server_error($e);}
