<?php
declare(strict_types=1);
/** Phase 117: read-only cross-channel manual audit action progress. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
$channelRaw=$_GET['channel_id']??null;
$channelId=$channelRaw===null||$channelRaw===''?null:filter_var($channelRaw,FILTER_VALIDATE_INT);
$status=$_GET['status']??'all';
$statuses=['all','open','in_progress','completed','dismissed'];
if($limit===false||$limit<1||$limit>200||($channelId!==null&&($channelId===false||$channelId<1))||!is_string($status)||!in_array($status,$statuses,true))json_response(['error'=>'Invalid limit (1-200), channel_id or status'],422);
try{
 $pdo=db();
 $where=[];$params=[];
 if($channelId!==null){$where[]='a.channel_id=?';$params[]=$channelId;}
 if($status!=='all'){$where[]='a.status=?';$params[]=$status;}
 $condition=$where?' WHERE '.implode(' AND ',$where):'';
 $summary=$pdo->prepare("SELECT a.status,COUNT(*) AS total FROM production_audit_risk_actions a".$condition." GROUP BY a.status");
 $summary->execute($params);
 $counts=['open'=>0,'in_progress'=>0,'completed'=>0,'dismissed'=>0];
 foreach($summary->fetchAll(PDO::FETCH_ASSOC) as $row)$counts[$row['status']]=(int)$row['total'];
 $q=$pdo->prepare("SELECT a.id,a.channel_id,c.name AS channel_name,a.recommendation_code,a.source_snapshot_id,a.status,a.notes,a.created_at,a.updated_at FROM production_audit_risk_actions a JOIN channels c ON c.id=a.channel_id".$condition." ORDER BY a.updated_at DESC,a.id DESC LIMIT ".(int)$limit);
 $q->execute($params);
 $recent=$q->fetchAll(PDO::FETCH_ASSOC);
 $byChannel=$pdo->prepare("SELECT a.channel_id,c.name AS channel_name,a.status,COUNT(*) AS total FROM production_audit_risk_actions a JOIN channels c ON c.id=a.channel_id".$condition." GROUP BY a.channel_id,c.name,a.status ORDER BY a.channel_id ASC LIMIT 800");
 $byChannel->execute($params);$channels=[];$groupRows=$byChannel->fetchAll(PDO::FETCH_ASSOC);
 foreach($groupRows as $row){
  $id=(int)$row['channel_id'];
  if(!isset($channels[$id]))$channels[$id]=['channel_id'=>$id,'channel_name'=>$row['channel_name'],'counts'=>['open'=>0,'in_progress'=>0,'completed'=>0,'dismissed'=>0]];
  $channels[$id]['counts'][$row['status']]=(int)$row['total'];
 }
 json_response(['counts'=>$counts,'total'=>array_sum($counts),'recent'=>$recent,'channels'=>array_values($channels),'recent_limit'=>$limit,'channel_group_row_limit'=>800,'channel_breakdown_truncated'=>count($groupRows)===800,'filters'=>['channel_id'=>$channelId,'status'=>$status],'read_only'=>true,'no_automatic_actions'=>true,'note'=>'Manual self-reported action statuses only; completed does not verify a successful review or authorize publishing. Channel breakdown is capped at 800 grouped rows.']);
}catch(Throwable $e){server_error($e);}
