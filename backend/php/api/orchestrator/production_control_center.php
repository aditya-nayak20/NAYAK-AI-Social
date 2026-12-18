<?php
declare(strict_types=1);
/** Phase 100: unified read-only production control center. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_health_snapshot.php';
require_once __DIR__.'/../../services/channel_production_risk.php';
require_method('GET');require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if($days===false||!in_array($days,[7,30,90],true))json_response(['error'=>'days must be 7, 30 or 90'],422);
try{
 $pdo=db();
 $channels=calculate_channel_health_snapshot($pdo,$days);
 $riskQuery=$pdo->prepare('SELECT score,failed_tasks,activity_overdue,runtime_overdue,snapshot_at FROM channel_health_history WHERE channel_id=? AND window_days=? ORDER BY snapshot_at DESC,id DESC LIMIT 10');
 $summary=['channels'=>count($channels),'queued'=>0,'running'=>0,'awaiting_review'=>0,'failed'=>0,'risk_high'=>0,'risk_watch'=>0,'risk_unknown'=>0];
 foreach($channels as &$c){
  $riskQuery->execute([$c['channel_id'],$days]);
  $history=$riskQuery->fetchAll(PDO::FETCH_ASSOC);
  $c['risk']=channel_production_risk($history);
  $c['latest_snapshot_at']=$history[0]['snapshot_at']??null;
  foreach(['queued','running','awaiting_review','failed'] as $key)$summary[$key]+=$c[$key];
  if(in_array($c['risk']['level'],['high','watch','unknown'],true))$summary['risk_'.$c['risk']['level']]++;
 }
 unset($c);
 $workers=$pdo->query("SELECT worker_name,last_status,last_started_at,last_finished_at,TIMESTAMPDIFF(MINUTE,last_started_at,UTC_TIMESTAMP()) AS minutes_since_start FROM production_worker_heartbeats ORDER BY worker_name")->fetchAll(PDO::FETCH_ASSOC);
 json_response(['days'=>$days,'summary'=>$summary,'channels'=>$channels,'workers'=>$workers,'read_only'=>true,'automatic_actions'=>false,'publishing_enabled'=>false,'note'=>'Operational snapshot only. Awaiting review is not approved. Worker heartbeats are not proof that Windows processes are running. Risk is rules-based and not a prediction or YouTube compliance score.']);
}catch(Throwable $e){server_error($e);}
