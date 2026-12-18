<?php
declare(strict_types=1);
/** Phase 99: read-only operator risk assessment from manually saved snapshots. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_production_risk.php';
require_method('GET');require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
try{
 $pdo=db();
 $channels=$pdo->query('SELECT id,name FROM channels ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
 $q=$pdo->prepare('SELECT score,failed_tasks,activity_overdue,runtime_overdue,snapshot_at FROM channel_health_history WHERE channel_id=? AND window_days=? ORDER BY snapshot_at DESC,id DESC LIMIT 10');
 $out=[];
 foreach($channels as $c){
  $q->execute([(int)$c['id'],$days]);$history=$q->fetchAll(PDO::FETCH_ASSOC);
  $out[]=['channel_id'=>(int)$c['id'],'channel_name'=>$c['name'],'observed_snapshots'=>count($history),'latest_snapshot_at'=>$history[0]['snapshot_at']??null,'risk'=>channel_production_risk($history)];
 }
 json_response(['days'=>$days,'channels'=>$out,'read_only'=>true,'automatic_actions'=>false,'publishing_enabled'=>false,'note'=>'Rule-based operational warning, not a calibrated forecast or proof of future failures, content quality or platform compliance.']);
}catch(Throwable $e){server_error($e);}
