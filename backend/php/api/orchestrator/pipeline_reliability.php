<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
 if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
 $start=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->modify('-'.($days-1).' days')->format('Y-m-d 00:00:00');
 $q=$pdo->prepare("SELECT DATE(created_at) AS day,result,COUNT(*) AS total FROM pipeline_test_runs WHERE created_at>=? GROUP BY DATE(created_at),result ORDER BY day ASC");
 $q->execute([$start]);$daily=$q->fetchAll();
 $q=$pdo->prepare("SELECT result,COUNT(*) AS total FROM pipeline_test_runs WHERE created_at>=? GROUP BY result");
 $q->execute([$start]);$totals=['passed'=>0,'failed'=>0,'incomplete'=>0];
 foreach($q->fetchAll() as $r){if(isset($totals[$r['result']]))$totals[$r['result']]=(int)$r['total'];}
 $count=array_sum($totals);$rate=$count?round(100*$totals['passed']/$count,1):null;
 $q=$pdo->prepare("SELECT t.agent,t.status,COUNT(*) AS total FROM orchestrator_tasks t WHERE t.created_at>=? AND t.agent IN ('planner','script','seo') GROUP BY t.agent,t.status ORDER BY t.agent,t.status");
 $q->execute([$start]);$agents=$q->fetchAll();
 json_response(['days'=>$days,'start_utc'=>$start,'test_totals'=>$totals,'total_tests'=>$count,'reported_pass_rate_percent'=>$rate,'daily'=>$daily,'agent_task_statuses'=>$agents,'read_only'=>true,'note'=>'Test outcomes are recorded reports; agent statuses cover all orchestrator tasks, not just test runs. Awaiting_review is not approved.']);
}catch(Throwable $e){server_error($e);}
