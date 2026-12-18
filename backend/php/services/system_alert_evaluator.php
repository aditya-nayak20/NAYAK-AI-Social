<?php
declare(strict_types=1);
// Shared read-only heuristic evaluation. Caller supplies a PDO connection.
require_once __DIR__.'/task_execution_timeout.php';
function evaluate_system_alerts(PDO $pdo): array {
 $alerts=[];
 $q=$pdo->query("SELECT worker_name,last_started_at,last_status,TIMESTAMPDIFF(MINUTE,last_started_at,NOW()) AS age_minutes FROM production_worker_heartbeats WHERE worker_name IN ('agent','schedule','scene_image','video_render')");
 $workers=[];foreach($q->fetchAll() as $r)$workers[$r['worker_name']]=$r;
 $intervals=['agent'=>5,'schedule'=>5,'scene_image'=>15,'video_render'=>20];
 foreach($intervals as $name=>$interval){
  $r=$workers[$name]??null;
  if(!$r){$alerts[]=['level'=>'info','type'=>'worker_no_heartbeat','source'=>$name,'message'=>'No recorded heartbeat. Worker may be optional or not installed.','action'=>'Check Windows Scheduled Tasks and worker setup.'];continue;}
  if($r['last_status']==='failed')$alerts[]=['level'=>'warning','type'=>'worker_failed','source'=>$name,'message'=>'Last recorded worker run failed.','action'=>'Inspect local worker logs and Windows Task Scheduler history.'];
  elseif($r['age_minutes']!==null&&(int)$r['age_minutes']>$interval*3)$alerts[]=['level'=>'warning','type'=>'worker_stale','source'=>$name,'message'=>'Heartbeat older than three expected intervals.','action'=>'Check if the worker is enabled and inspect its logs.'];
 }
 $q=$pdo->query("SELECT agent,COUNT(*) AS failures FROM orchestrator_tasks WHERE status='failed' AND updated_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR) GROUP BY agent HAVING COUNT(*)>=3");
 foreach($q->fetchAll() as $r)$alerts[]=['level'=>'warning','type'=>'repeated_agent_failures','source'=>$r['agent'],'message'=>(int)$r['failures'].' failed tasks in the last 24 hours.','action'=>'Inspect provider quota, FastAPI health and task failure logs before retrying.'];
 $q=$pdo->query("SELECT COUNT(*) FROM orchestrator_tasks WHERE status='running' AND updated_at<DATE_SUB(NOW(),INTERVAL 30 MINUTE)");
 $stalled=(int)$q->fetchColumn();
 if($stalled>0)$alerts[]=['level'=>'warning','type'=>'possibly_stalled_tasks','source'=>'orchestrator','message'=>$stalled.' running tasks have not updated for 30+ minutes.','action'=>'Check workers and logs. Do not automatically reset running tasks.'];
 // Phase 93: bounded, aggregated timeout alerts with stable snapshot keys.
 // Observation thresholds are not leases and never authorize task takeover.
 $q=$pdo->query("SELECT t.agent,t.execution_stage,CASE WHEN t.execution_token IS NULL THEN 0 ELSE 1 END AS has_fencing_token,TIMESTAMPDIFF(SECOND,COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at),UTC_TIMESTAMP()) AS seconds_since_activity,TIMESTAMPDIFF(SECOND,COALESCE(t.execution_started_at,t.updated_at),UTC_TIMESTAMP()) AS execution_seconds FROM orchestrator_tasks t WHERE t.status='running'");
 $counts=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $task){
  $task['has_fencing_token']=(bool)$task['has_fencing_token'];
  $assessment=classify_task_execution_timeout($task);
  foreach($assessment['warning_codes'] as $code){
   $key=$code.'|'.$task['agent'];
   $counts[$key]=($counts[$key]??0)+1;
  }
 }
 foreach($counts as $key=>$count){
  [$code,$agent]=explode('|',$key,2);
  $alerts[]=['level'=>'warning','type'=>'execution_'.$code,'source'=>$agent,
   'message'=>$count.' running '.$agent.' task(s) flagged: '.$code.'. This is a diagnostic warning, not proof of an expired lease.',
   'action'=>'Inspect worker processes, provider calls and task activity before any manual triage. Never automatically reset or take over tasks.'];
 }
 $q=$pdo->query("SELECT COUNT(*) FROM pipeline_test_runs WHERE result IN ('failed','incomplete') AND created_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR)");
 $testFailures=(int)$q->fetchColumn();
 if($testFailures>=3)$alerts[]=['level'=>'warning','type'=>'repeated_test_failures','source'=>'tests','message'=>$testFailures.' reported failed/incomplete tests in the last 24 hours.','action'=>'Review test failure analysis and recorded test output.'];

 return $alerts;
}
