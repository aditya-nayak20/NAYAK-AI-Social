<?php
declare(strict_types=1);
/** Phase 94: read-only, per-channel and per-agent reliability report. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/task_execution_timeout.php';
require_method('GET');require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
$channel=null;
if(isset($_GET['channel_id'])&&$_GET['channel_id']!==''){
 $channel=filter_var($_GET['channel_id'],FILTER_VALIDATE_INT);
 if($channel===false||$channel<1)json_response(['error'=>'Invalid channel_id'],422);
}
try{
 $pdo=db();
 $start=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->modify('-'.($days-1).' days')->format('Y-m-d 00:00:00');
 $where="t.created_at>=? AND t.agent IN ('planner','script','seo')";
 $args=[$start];
 if($channel!==null){$where.=' AND p.channel_id=?';$args[]=$channel;}
 $sql="SELECT p.channel_id,c.name AS channel_name,t.agent,
 COUNT(*) AS total,
 SUM(t.status='queued') AS queued,
 SUM(t.status='running') AS running,
 SUM(t.status='failed') AS failed,
 SUM(t.status='awaiting_review') AS awaiting_review,
 SUM(t.status NOT IN ('queued','running','failed','awaiting_review')) AS other,
 SUM(CASE WHEN t.status='awaiting_review' AND t.execution_started_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND,t.execution_started_at,t.updated_at) ELSE 0 END) AS execution_elapsed_sum,
 SUM(CASE WHEN t.status='awaiting_review' AND t.execution_started_at IS NOT NULL THEN 1 ELSE 0 END) AS execution_elapsed_count,
 SUM(CASE WHEN t.status='running' AND TIMESTAMPDIFF(SECOND,COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at),UTC_TIMESTAMP())>=1800 THEN 1 ELSE 0 END) AS activity_overdue,
 SUM(CASE WHEN t.status='running' AND TIMESTAMPDIFF(SECOND,COALESCE(t.execution_started_at,t.updated_at),UTC_TIMESTAMP())>=3600 THEN 1 ELSE 0 END) AS runtime_overdue,
 SUM(CASE WHEN t.status='running' AND t.execution_stage='provider_call' AND TIMESTAMPDIFF(SECOND,COALESCE(t.execution_activity_at,t.execution_started_at,t.updated_at),UTC_TIMESTAMP())>=1800 THEN 1 ELSE 0 END) AS provider_call_overdue,
 SUM(CASE WHEN t.status='running' AND t.execution_token IS NULL THEN 1 ELSE 0 END) AS missing_fencing_token
 FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id
 WHERE ".$where." GROUP BY p.channel_id,c.name,t.agent ORDER BY p.channel_id,t.agent";
 $q=$pdo->prepare($sql);$q->execute($args);$out=[];$summary=['total'=>0,'queued'=>0,'running'=>0,'failed'=>0,'awaiting_review'=>0,'activity_overdue'=>0,'runtime_overdue'=>0,'provider_call_overdue'=>0,'missing_fencing_token'=>0];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
  foreach($summary as $key=>$_){$r[$key]=(int)$r[$key];$summary[$key]+=$r[$key];}
  $r['other']=(int)$r['other'];
  $sum=(int)$r['execution_elapsed_sum'];$count=(int)$r['execution_elapsed_count'];
  $r['avg_observed_execution_seconds']=$count>0?round($sum/$count,1):null;
  unset($r['execution_elapsed_sum'],$r['execution_elapsed_count']);
  $terminal=$r['failed']+$r['awaiting_review'];
  $r['draft_completion_percent']=$terminal>0?round(100*$r['awaiting_review']/$terminal,1):null;
  $out[]=$r;
 }
 $terminal=$summary['failed']+$summary['awaiting_review'];
 $summary['draft_completion_percent']=$terminal>0?round(100*$summary['awaiting_review']/$terminal,1):null;
 json_response(['days'=>$days,'channel_id'=>$channel,'summary'=>$summary,'agents'=>$out,'read_only'=>true,'automatic_recovery'=>false,'publishing_enabled'=>false,
 'note'=>'Draft completion is awaiting_review, not approved or published. Timeout flags are checkpoint-based warnings, not proof of expired leases. Execution average covers tasks with execution_started_at and includes DB processing; not a provider-only latency metric. Counts use task creation date.']);
}catch(Throwable $e){server_error($e);}
