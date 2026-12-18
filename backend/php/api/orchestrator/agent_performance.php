<?php
declare(strict_types=1);
/** Phase 79: read-only agent throughput/status dashboard. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
$channel=null;
if(isset($_GET['channel_id'])){
 $channel=filter_var($_GET['channel_id'],FILTER_VALIDATE_INT);
 if(!$channel||$channel<1)json_response(['error'=>'Invalid channel_id'],422);
}
try{
 $pdo=db();
 $start=(new DateTimeImmutable('now',new DateTimeZone('UTC')))->modify('-'.($days-1).' days')->format('Y-m-d 00:00:00');
 $where='t.created_at>=? AND t.agent IN (\'planner\',\'script\',\'seo\')';
 $params=[$start];
 if($channel!==null){$where.=' AND p.channel_id=?';$params[]=$channel;}
 $sql="SELECT p.channel_id,c.name AS channel_name,t.agent,t.status,COUNT(*) AS total,
 SUM(CASE WHEN t.status='awaiting_review' THEN 1 ELSE 0 END) AS awaiting_review,
 SUM(CASE WHEN t.status='failed' THEN 1 ELSE 0 END) AS failed,
 SUM(CASE WHEN t.status='queued' THEN 1 ELSE 0 END) AS queued,
 SUM(CASE WHEN t.status='running' THEN 1 ELSE 0 END) AS running,
 SUM(CASE WHEN t.status='awaiting_review' THEN TIMESTAMPDIFF(SECOND,t.created_at,t.updated_at) ELSE NULL END) AS completed_elapsed_seconds,
 SUM(CASE WHEN t.status='awaiting_review' THEN 1 ELSE 0 END) AS completed_elapsed_count
 FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id
 LEFT JOIN channels c ON c.id=p.channel_id WHERE ".$where."
 GROUP BY p.channel_id,c.name,t.agent,t.status ORDER BY p.channel_id,t.agent,t.status";
 $q=$pdo->prepare($sql);$q->execute($params);
 $groups=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
  $key=($r['channel_id']===null?'unassigned':(string)$r['channel_id']).'|'.$r['agent'];
  if(!isset($groups[$key]))$groups[$key]=['channel_id'=>$r['channel_id']===null?null:(int)$r['channel_id'],'channel_name'=>$r['channel_name']??'Unassigned','agent'=>$r['agent'],'total'=>0,'awaiting_review'=>0,'failed'=>0,'queued'=>0,'running'=>0,'other'=>0,'elapsed_sum'=>0,'elapsed_count'=>0];
  $g=&$groups[$key];$n=(int)$r['total'];$g['total']+=$n;
  if(in_array($r['status'],['awaiting_review','failed','queued','running'],true))$g[$r['status']]+=$n;
  else $g['other']+=$n;
  $g['elapsed_sum']+=(int)($r['completed_elapsed_seconds']??0);
  $g['elapsed_count']+=(int)($r['completed_elapsed_count']??0);
  unset($g);
 }
 $out=[];
 foreach($groups as $g){
  $terminal=$g['awaiting_review']+$g['failed'];
  $out[]=['channel_id'=>$g['channel_id'],'channel_name'=>$g['channel_name'],'agent'=>$g['agent'],
   'total'=>$g['total'],'awaiting_review'=>$g['awaiting_review'],'failed'=>$g['failed'],
   'queued'=>$g['queued'],'running'=>$g['running'],'other'=>$g['other'],
   'observed_terminal_success_percent'=>$terminal?round(100*$g['awaiting_review']/$terminal,1):null,
   'avg_creation_to_review_seconds'=>$g['elapsed_count']?round($g['elapsed_sum']/$g['elapsed_count'],1):null];
 }
 json_response(['days'=>$days,'channel_id'=>$channel,'agents'=>$out,'read_only'=>true,'publishing_enabled'=>false,
 'note'=>'Success means awaiting_review, NOT human-approved or published. Elapsed time is created_at to updated_at, includes queue waiting and is NOT pure AI execution latency. Failed/awaiting_review rates exclude pending tasks.']);
}catch(Throwable $e){server_error($e);}
