<?php
declare(strict_types=1);
/** Phase 97: local history GET; explicit token-gated manual snapshot POST. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_health_snapshot.php';
require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
  $q=$pdo->prepare("SELECT h.id,h.channel_id,c.name AS channel_name,h.window_days,h.score,h.grade,h.total_tasks,h.failed_tasks,h.running_tasks,h.activity_overdue,h.runtime_overdue,h.snapshot_at FROM channel_health_history h JOIN channels c ON c.id=h.channel_id WHERE h.window_days=? ORDER BY h.snapshot_at DESC,h.id DESC LIMIT 200");
  $q->execute([$days]);
  json_response(['history'=>$q->fetchAll(PDO::FETCH_ASSOC),'read_only'=>true,'automatic_snapshot'=>false]);
 }
 require_method('POST');require_write_token();
 $d=request_json();
 $window=filter_var($d['days']??null,FILTER_VALIDATE_INT);
 if($window===false||$window<1||$window>90||($d['confirmation']??'')!=='RECORD_CHANNEL_HEALTH_SNAPSHOT')json_response(['error'=>'Valid days and explicit confirmation required'],422);
 $channels=calculate_channel_health_snapshot($pdo,$window);
 $snapshotId=bin2hex(random_bytes(16));
 $pdo->beginTransaction();
 $insert=$pdo->prepare("INSERT INTO channel_health_history(snapshot_id,channel_id,window_days,score,grade,total_tasks,failed_tasks,running_tasks,activity_overdue,runtime_overdue,snapshot_at) VALUES(?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())");
 foreach($channels as $c){
  $insert->execute([$snapshotId,$c['channel_id'],$window,$c['health']['score'],$c['health']['grade'],$c['total'],$c['failed'],$c['running'],$c['activity_overdue'],$c['runtime_overdue']]);
 }
 $pdo->commit();
 json_response(['snapshot_id'=>$snapshotId,'recorded'=>count($channels),'window_days'=>$window,'automatic_actions'=>false,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
