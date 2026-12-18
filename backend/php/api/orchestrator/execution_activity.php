<?php
declare(strict_types=1);
/** Phase 91: read-only task activity monitor; no lease expiration or reset. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/task_execution_timeout.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $q=$pdo->query("SELECT t.id AS task_id,t.project_id,t.agent,t.status,t.attempts,t.max_attempts,t.execution_stage,t.execution_started_at,t.execution_activity_at,t.updated_at,p.channel_id,c.name AS channel_name,TIMESTAMPDIFF(SECOND,COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at),UTC_TIMESTAMP()) AS seconds_since_activity,TIMESTAMPDIFF(SECOND,COALESCE(t.execution_started_at,t.updated_at),UTC_TIMESTAMP()) AS execution_seconds,CASE WHEN t.execution_token IS NULL THEN 0 ELSE 1 END AS has_fencing_token FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id WHERE t.status='running' ORDER BY COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at) ASC LIMIT 100");
 $rows=$q->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as &$row){
  $age=max(0,(int)$row['seconds_since_activity']);
  $row['possibly_stalled']=$age>=1800;
  $row['has_fencing_token']=(bool)$row['has_fencing_token'];
  $row['seconds_since_activity']=$age;
  $row['execution_seconds']=max(0,(int)$row['execution_seconds']);
  $row['timeout_monitor']=classify_task_execution_timeout($row);
 }
 unset($row);
 json_response(['tasks'=>$rows,'stale_threshold_seconds'=>1800,'automatic_recovery'=>false,'lease_renewal_enabled'=>false,'automatic_takeover'=>false,'runtime_warning_seconds'=>3600,'note'=>'Activity timestamps are checkpoints, not periodic heartbeats. A blocked provider call can appear stale while still running.']);
}catch(Throwable $e){server_error($e);}
