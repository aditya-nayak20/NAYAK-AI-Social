<?php
declare(strict_types=1);
/** Phase 121: local deadline and reminder indicators, no background sends. */
require_once __DIR__.'/../../config/bootstrap.php';
require_local_request();
$states=['unscheduled','scheduled','due_soon','overdue','closed'];
try{
 $pdo=db();
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  $limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
  $scope=$_GET['scope']??'pending';$state=$_GET['state']??'all';
  if($channel===false||$channel<1||$limit===false||$limit<1||$limit>200||!in_array($scope,['pending','all'],true)||!in_array($state,array_merge(['all'],$states),true))
   json_response(['error'=>'Invalid channel_id, scope, state or limit (1-200)'],422);
  $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
  $pdo->beginTransaction();
  $now=(string)$pdo->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
  $base="SELECT a.id,a.status,a.recommendation_code,a.created_at,d.due_at,COALESCE(d.reminder_hours,0) AS reminder_hours,COALESCE(d.revision,0) AS revision,
 CASE WHEN a.status IN ('completed','dismissed') THEN 'closed'
 WHEN d.due_at IS NULL THEN 'unscheduled'
 WHEN d.due_at<=? THEN 'overdue'
 WHEN d.reminder_hours>0 AND TIMESTAMPDIFF(SECOND,?,d.due_at)<=d.reminder_hours*3600 THEN 'due_soon'
 ELSE 'scheduled' END AS deadline_state
 FROM production_audit_risk_actions a LEFT JOIN production_audit_action_deadlines d ON d.action_id=a.id WHERE a.channel_id=?";
  $params=[$now,$now,$channel];
  if($scope==='pending')$base.=" AND a.status IN ('open','in_progress')";
  $q=$pdo->prepare('SELECT deadline_state,COUNT(*) AS total FROM ('.$base.') x GROUP BY deadline_state');
  $q->execute($params);$counts=array_fill_keys($states,0);
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$counts[$row['deadline_state']]=(int)$row['total'];
  $list='SELECT * FROM ('.$base.') x';
  if($state!=='all'){$list.=' WHERE deadline_state=?';$params[]=$state;}
  $order=" ORDER BY CASE deadline_state WHEN 'overdue' THEN 0 WHEN 'due_soon' THEN 1 WHEN 'scheduled' THEN 2 WHEN 'unscheduled' THEN 3 ELSE 4 END,due_at ASC,created_at ASC,id ASC LIMIT ";
  $q=$pdo->prepare($list.$order.(int)$limit);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
  $events=[];$eventTruncated=false;
  if($rows){
   $ids=array_column($rows,'id');$marks=implode(',',array_fill(0,count($ids),'?'));
   $q=$pdo->prepare('SELECT action_id,revision,previous_due_at,new_due_at,previous_reminder_hours,new_reminder_hours,notes,recorded_at FROM production_audit_action_deadline_events WHERE action_id IN ('.$marks.') ORDER BY id DESC LIMIT 501');
   $q->execute($ids);$events=$q->fetchAll(PDO::FETCH_ASSOC);
   $eventTruncated=count($events)>500;if($eventTruncated)array_pop($events);
  }
  $pdo->commit();
  foreach($rows as &$row){$row['id']=(string)$row['id'];$row['revision']=(string)$row['revision'];}unset($row);
  foreach($events as &$event){$event['action_id']=(string)$event['action_id'];$event['revision']=(string)$event['revision'];}unset($event);
  $matching=$state==='all'?array_sum($counts):$counts[$state];
  json_response(['as_of_utc'=>$now,'counts'=>$counts,'matching'=>$matching,'actions'=>$rows,'events'=>$events,'list_truncated'=>$matching>count($rows),'event_history_truncated'=>$eventTruncated,'limit'=>$limit,'event_limit'=>500,'notifications_sent'=>false,'no_automatic_actions'=>true]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['action_id']??null,FILTER_VALIDATE_INT);
 $revision=filter_var($d['expected_revision']??null,FILTER_VALIDATE_INT);
 $hours=filter_var($d['reminder_hours']??null,FILTER_VALIDATE_INT);
 $notes=is_string($d['notes']??null)?trim($d['notes']):'';
 $raw=$d['due_at']??null;$due=null;
 $validDue=array_key_exists('due_at',$d)&&$raw===null;
 if(is_string($raw)&&preg_match('/^(20[0-9]{2}|2100)-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D',$raw)){
  $parsed=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('UTC'));
  if($parsed!==false&&$parsed->format('Y-m-d\TH:i')===$raw){$due=$parsed->format('Y-m-d H:i:s');$validDue=true;}
 }
 if($id===false||$id<1||$revision===false||$revision<0||$hours===false||$hours<0||$hours>720||!$validDue||($due===null&&$hours!==0)||strlen($notes)<10||strlen($notes)>1000||($d['confirmation']??'')!=='UPDATE_AUDIT_DEADLINE')
  json_response(['error'=>'Valid action, revision, UTC deadline (2000-2100) or null, reminder hours (0-720), reason and confirmation required'],422);
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT status FROM production_audit_risk_actions WHERE id=? FOR UPDATE');$q->execute([$id]);$status=$q->fetchColumn();
 if($status===false){$pdo->rollBack();json_response(['error'=>'Action not found'],404);}
 if(!in_array($status,['open','in_progress'],true)){$pdo->rollBack();json_response(['error'=>'Only pending actions can change deadlines'],409);}
 $q=$pdo->prepare('SELECT due_at,reminder_hours,revision FROM production_audit_action_deadlines WHERE action_id=? FOR UPDATE');$q->execute([$id]);$previous=$q->fetch(PDO::FETCH_ASSOC)?:['due_at'=>null,'reminder_hours'=>0,'revision'=>0];
 if((int)$previous['revision']!==$revision){$pdo->rollBack();json_response(['error'=>'Deadline changed; refresh before retrying'],409);}
 if($previous['due_at']===$due&&(int)$previous['reminder_hours']===$hours){$pdo->rollBack();json_response(['error'=>'Deadline unchanged'],409);}
 $next=$revision+1;
 $q=$pdo->prepare('INSERT INTO production_audit_action_deadlines(action_id,due_at,reminder_hours,revision,updated_at) VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE due_at=VALUES(due_at),reminder_hours=VALUES(reminder_hours),revision=VALUES(revision),updated_at=UTC_TIMESTAMP()');
 $q->execute([$id,$due,$hours,$next]);
 $q=$pdo->prepare('INSERT INTO production_audit_action_deadline_events(action_id,revision,previous_due_at,new_due_at,previous_reminder_hours,new_reminder_hours,notes,recorded_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())');
 $q->execute([$id,$next,$previous['due_at'],$due,(int)$previous['reminder_hours'],$hours,$notes]);
 $pdo->commit();json_response(['action_id'=>(string)$id,'due_at'=>$due,'reminder_hours'=>$hours,'revision'=>(string)$next,'notifications_sent'=>false,'no_automatic_actions'=>true]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
