<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();$alerts=[];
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
 $q=$pdo->query("SELECT COUNT(*) FROM pipeline_test_runs WHERE result IN ('failed','incomplete') AND created_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR)");
 $testFailures=(int)$q->fetchColumn();
 if($testFailures>=3)$alerts[]=['level'=>'warning','type'=>'repeated_test_failures','source'=>'tests','message'=>$testFailures.' reported failed/incomplete tests in the last 24 hours.','action'=>'Review test failure analysis and recorded test output.'];
 json_response(['alerts'=>$alerts,'total'=>count($alerts),'read_only'=>true,'automatic_actions'=>false,'note'=>'Heuristic alerts from DB snapshots. Missing optional workers are informational, not proof of outage. No push notifications.']);
}catch(Throwable $e){server_error($e);}
