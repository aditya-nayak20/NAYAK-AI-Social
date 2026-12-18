<?php
declare(strict_types=1);
/** Phase 98: localhost-only, read-only health trend from saved manual snapshots. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_health_trend.php';
require_method('GET');require_local_request();
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if($days===false||$days<1||$days>90)json_response(['error'=>'days must be 1-90'],422);
try{
 $pdo=db();
 $q=$pdo->prepare("SELECT c.id AS channel_id,c.name AS channel_name,h.id,h.score,h.grade,h.snapshot_at FROM channels c LEFT JOIN channel_health_history h ON h.channel_id=c.id AND h.window_days=? ORDER BY c.id,h.snapshot_at DESC,h.id DESC");
 $q->execute([$days]);$groups=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
  $id=(int)$r['channel_id'];
  if(!isset($groups[$id]))$groups[$id]=['channel_id'=>$id,'channel_name'=>$r['channel_name'],'scores'=>[],'snapshot_count'=>0,'last_snapshot_at'=>null];
  if($r['id']===null)continue;
  $groups[$id]['snapshot_count']++;
  if($groups[$id]['last_snapshot_at']===null)$groups[$id]['last_snapshot_at']=$r['snapshot_at'];
  if(count($groups[$id]['scores'])<10)$groups[$id]['scores'][]=$r['score']===null?null:(int)$r['score'];
 }
 $out=[];
 foreach($groups as $g){
  $g['trend']=channel_health_trend($g['scores']);
  $g['recent_scores']=$g['scores'];
  unset($g['scores']);
  $out[]=$g;
 }
 json_response(['days'=>$days,'channels'=>$out,'read_only'=>true,'automatic_actions'=>false,'publishing_enabled'=>false,'note'=>'Trends compare manually saved snapshots of the same observation window. No snapshot is written by this GET. Changes may reflect overlapping task windows or manual snapshot timing, not causal improvement.']);
}catch(Throwable $e){server_error($e);}
