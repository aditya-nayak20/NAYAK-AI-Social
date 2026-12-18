<?php
declare(strict_types=1);
/** Phase 119: manual review priority and local escalation markers. */
require_once __DIR__.'/../../config/bootstrap.php';
require_local_request();
$priorities=['low','normal','high','urgent'];
try{
 $pdo=db();
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  $limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
  $scope=$_GET['scope']??'pending';
  $priority=$_GET['priority']??'all';
  $escalated=$_GET['escalated']??'all';
  if($channel===false||$channel<1||$limit===false||$limit<1||$limit>200||!in_array($scope,['pending','all'],true)||!in_array($priority,array_merge(['all'],$priorities),true)||!in_array($escalated,['all','0','1'],true))
   json_response(['error'=>'Invalid channel_id, filters or limit (1-200)'],422);
  $sql="SELECT a.id,a.status,a.recommendation_code,a.created_at,COALESCE(p.priority,'normal') AS priority,COALESCE(p.escalated,0) AS escalated,COALESCE(p.revision,0) AS revision,p.updated_at AS priority_updated_at FROM production_audit_risk_actions a LEFT JOIN production_audit_action_priority p ON p.action_id=a.id WHERE a.channel_id=?";
  $params=[$channel];
  if($scope==='pending')$sql.=" AND a.status IN ('open','in_progress')";
  if($priority!=='all'){$sql.=" AND COALESCE(p.priority,'normal')=?";$params[]=$priority;}
  if($escalated!=='all'){$sql.=' AND COALESCE(p.escalated,0)=?';$params[]=(int)$escalated;}
  $sql.=" ORDER BY CASE WHEN a.status IN ('open','in_progress') THEN 0 ELSE 1 END,COALESCE(p.escalated,0) DESC,CASE COALESCE(p.priority,'normal') WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'normal' THEN 2 ELSE 1 END DESC,a.created_at ASC,a.id ASC LIMIT ".($limit+1);
  $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
  $pdo->beginTransaction();
  $q=$pdo->prepare($sql);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
  $truncated=count($rows)>$limit;if($truncated)array_pop($rows);
  $events=[];$eventTruncated=false;
  if($rows){
   $ids=array_column($rows,'id');$marks=implode(',',array_fill(0,count($ids),'?'));
   $q=$pdo->prepare('SELECT id,action_id,revision,previous_priority,new_priority,previous_escalated,new_escalated,notes,recorded_at FROM production_audit_action_priority_events WHERE action_id IN ('.$marks.') ORDER BY id DESC LIMIT 501');
   $q->execute($ids);$events=$q->fetchAll(PDO::FETCH_ASSOC);
   $eventTruncated=count($events)>500;if($eventTruncated)array_pop($events);
  }
  $pdo->commit();
  foreach($rows as &$row){$row['id']=(string)$row['id'];$row['revision']=(string)$row['revision'];}
  unset($row);
  foreach($events as &$event){$event['action_id']=(string)$event['action_id'];$event['revision']=(string)$event['revision'];}
  unset($event);
  json_response(['actions'=>$rows,'events'=>$events,'list_truncated'=>$truncated,'event_history_truncated'=>$eventTruncated,'limit'=>$limit,'event_limit'=>500,'no_automatic_actions'=>true]);
 }
 require_method('POST');require_write_token();
 $d=request_json();
 $id=filter_var($d['action_id']??null,FILTER_VALIDATE_INT);
 $revision=filter_var($d['expected_revision']??null,FILTER_VALIDATE_INT);
 $priority=$d['priority']??null;$escalated=$d['escalated']??null;
 $notes=is_string($d['notes']??null)?trim($d['notes']):'';
 if($id===false||$id<1||$revision===false||$revision<0||!in_array($priority,$priorities,true)||!is_bool($escalated)||strlen($notes)<10||strlen($notes)>1000||($d['confirmation']??'')!=='UPDATE_AUDIT_PRIORITY')
  json_response(['error'=>'Valid action, revision, priority, boolean escalation, reason (10-1000 bytes) and confirmation required'],422);
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT status FROM production_audit_risk_actions WHERE id=? FOR UPDATE');$q->execute([$id]);$status=$q->fetchColumn();
 if($status===false){$pdo->rollBack();json_response(['error'=>'Action not found'],404);}
 if(!in_array($status,['open','in_progress'],true)){$pdo->rollBack();json_response(['error'=>'Only pending actions can be classified'],409);}
 $q=$pdo->prepare('SELECT priority,escalated,revision FROM production_audit_action_priority WHERE action_id=? FOR UPDATE');$q->execute([$id]);$old=$q->fetch(PDO::FETCH_ASSOC);
 $previous=$old?:['priority'=>'normal','escalated'=>0,'revision'=>0];
 if((int)$previous['revision']!==$revision){$pdo->rollBack();json_response(['error'=>'Classification changed; refresh before retrying'],409);}
 if($previous['priority']===$priority&&(int)$previous['escalated']===(int)$escalated){$pdo->rollBack();json_response(['error'=>'Classification unchanged'],409);}
 $next=$revision+1;
 $q=$pdo->prepare('INSERT INTO production_audit_action_priority(action_id,priority,escalated,revision,updated_at) VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE priority=VALUES(priority),escalated=VALUES(escalated),revision=VALUES(revision),updated_at=UTC_TIMESTAMP()');
 $q->execute([$id,$priority,(int)$escalated,$next]);
 $q=$pdo->prepare('INSERT INTO production_audit_action_priority_events(action_id,revision,previous_priority,new_priority,previous_escalated,new_escalated,notes,recorded_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())');
 $q->execute([$id,$next,$previous['priority'],$priority,(int)$previous['escalated'],(int)$escalated,$notes]);
 $pdo->commit();json_response(['action_id'=>$id,'priority'=>$priority,'escalated'=>$escalated,'revision'=>$next,'no_automatic_actions'=>true]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
