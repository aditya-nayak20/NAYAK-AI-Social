<?php
declare(strict_types=1);
/** Phase 118: read-only aging of pending manual audit actions. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$channelRaw=$_GET['channel_id']??'';
$channelId=$channelRaw===''?null:filter_var($channelRaw,FILTER_VALIDATE_INT);
$hours=filter_var($_GET['overdue_hours']??72,FILTER_VALIDATE_INT);
$limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
$status=$_GET['status']??'all';
$view=$_GET['view']??'all';
if(($channelId!==null&&($channelId===false||$channelId<1))||$hours===false||$hours<1||$hours>720||$limit===false||$limit<1||$limit>200||!in_array($status,['all','open','in_progress'],true)||!in_array($view,['all','overdue'],true))
 json_response(['error'=>'Invalid channel_id, status, view, overdue_hours (1-720) or limit (1-200)'],422);
try{
 $pdo=db();
 $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
 $pdo->beginTransaction();
 $asOf=new DateTimeImmutable((string)$pdo->query('SELECT UTC_TIMESTAMP()')->fetchColumn(),new DateTimeZone('UTC'));
 $cutoff=fn(int $h):string=>$asOf->modify('-'.$h.' hours')->format('Y-m-d H:i:s');
 $now=$asOf->format('Y-m-d H:i:s');
 $overdue=$cutoff($hours);
 $condition=" WHERE a.status IN ('open','in_progress')";
 $params=[];
 if($channelId!==null){$condition.=' AND a.channel_id=?';$params[]=$channelId;}
 if($status!=='all'){$condition.=' AND a.status=?';$params[]=$status;}
 $from=' FROM production_audit_risk_actions a JOIN channels c ON c.id=a.channel_id';
 $summarySql="SELECT COUNT(*) AS pending,
 COALESCE(SUM(CASE WHEN a.created_at<=? THEN 1 ELSE 0 END),0) AS overdue,
 COALESCE(SUM(CASE WHEN a.created_at>? THEN 1 ELSE 0 END),0) AS under_24h,
 COALESCE(SUM(CASE WHEN a.created_at<=? AND a.created_at>? THEN 1 ELSE 0 END),0) AS age_24_72h,
 COALESCE(SUM(CASE WHEN a.created_at<=? AND a.created_at>? THEN 1 ELSE 0 END),0) AS age_72_168h,
 COALESCE(SUM(CASE WHEN a.created_at<=? THEN 1 ELSE 0 END),0) AS age_168h_plus,
 COALESCE(SUM(CASE WHEN a.created_at>? THEN 1 ELSE 0 END),0) AS future_timestamps";
 $q=$pdo->prepare($summarySql.$from.$condition);
 $q->execute(array_merge([$overdue,$cutoff(24),$cutoff(24),$cutoff(72),$cutoff(72),$cutoff(168),$cutoff(168),$now],$params));
 $summary=array_map('intval',$q->fetch(PDO::FETCH_ASSOC));
 $summary['not_overdue']=$summary['pending']-$summary['overdue'];
 $rowCondition=$condition;$rowParams=$params;
 if($view==='overdue'){$rowCondition.=' AND a.created_at<=?';$rowParams[]=$overdue;}
 $q=$pdo->prepare('SELECT a.id,a.channel_id,c.name AS channel_name,a.recommendation_code,a.status,a.created_at,a.updated_at'.$from.$rowCondition.' ORDER BY a.created_at ASC,a.id ASC LIMIT '.(int)$limit);
 $q->execute($rowParams);
 $rows=$q->fetchAll(PDO::FETCH_ASSOC);
 $pdo->commit();
 foreach($rows as &$row){
  $created=new DateTimeImmutable($row['created_at'],new DateTimeZone('UTC'));
  $row['age_hours']=round(max(0,$asOf->getTimestamp()-$created->getTimestamp())/3600,2);
  $row['overdue']=$row['created_at']<=$overdue;
 }
 unset($row);
 $matching=$view==='overdue'?$summary['overdue']:$summary['pending'];
 json_response(['summary'=>$summary,'actions'=>$rows,'matching'=>$matching,'list_truncated'=>$matching>count($rows),'filters'=>['channel_id'=>$channelId,'status'=>$status,'view'=>$view,'overdue_hours'=>$hours,'limit'=>$limit],'as_of_utc'=>$now,'read_only'=>true,'no_automatic_actions'=>true,'note'=>'Age is measured since creation, not the last update. Overdue is a configurable manual review indicator, not a compliance finding or permission to publish.']);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
