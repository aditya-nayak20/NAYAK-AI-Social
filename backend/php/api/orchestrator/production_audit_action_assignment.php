<?php
declare(strict_types=1);
/** Phase 120: manual responsibility labels without scheduling AI work. */
require_once __DIR__.'/../../config/bootstrap.php';
require_local_request();
$types=['unassigned','team','agent'];
$agents=['planner','script','seo'];
try{
 $pdo=db();
 if(($_SERVER['REQUEST_METHOD']??'')==='GET'){
  $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  $limit=filter_var($_GET['limit']??50,FILTER_VALIDATE_INT);
  $scope=$_GET['scope']??'pending';
  $type=$_GET['owner_type']??'all';
  if($channel===false||$channel<1||$limit===false||$limit<1||$limit>200||!in_array($scope,['pending','all'],true)||!in_array($type,array_merge(['all'],$types),true))
   json_response(['error'=>'Invalid channel_id, scope, owner_type or limit (1-200)'],422);
  $base=" FROM production_audit_risk_actions a LEFT JOIN production_audit_action_assignments s ON s.action_id=a.id WHERE a.channel_id=?";
  $params=[$channel];
  if($scope==='pending')$base.=" AND a.status IN ('open','in_progress')";
  $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT COALESCE(s.owner_type,'unassigned') AS owner_type,COUNT(*) AS total".$base." GROUP BY COALESCE(s.owner_type,'unassigned')");
  $q->execute($params);$counts=['unassigned'=>0,'team'=>0,'agent'=>0];
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$counts[$row['owner_type']]=(int)$row['total'];
  if($type!=='all'){$base.=" AND COALESCE(s.owner_type,'unassigned')=?";$params[]=$type;}
  $sql="SELECT a.id,a.status,a.recommendation_code,a.created_at,COALESCE(s.owner_type,'unassigned') AS owner_type,COALESCE(s.owner_label,'') AS owner_label,COALESCE(s.revision,0) AS revision,s.updated_at AS assignment_updated_at";
  $order=" ORDER BY CASE WHEN a.status IN ('open','in_progress') THEN 0 ELSE 1 END,CASE WHEN COALESCE(s.owner_type,'unassigned')='unassigned' THEN 0 ELSE 1 END,a.created_at ASC,a.id ASC LIMIT ";
  $q=$pdo->prepare($sql.$base.$order.(int)$limit);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
  $events=[];$eventTruncated=false;
  if($rows){
   $ids=array_column($rows,'id');$marks=implode(',',array_fill(0,count($ids),'?'));
   $q=$pdo->prepare('SELECT action_id,revision,previous_owner_type,previous_owner_label,new_owner_type,new_owner_label,notes,recorded_at FROM production_audit_action_assignment_events WHERE action_id IN ('.$marks.') ORDER BY id DESC LIMIT 501');
   $q->execute($ids);$events=$q->fetchAll(PDO::FETCH_ASSOC);
   $eventTruncated=count($events)>500;if($eventTruncated)array_pop($events);
  }
  $pdo->commit();
  foreach($rows as &$row){$row['id']=(string)$row['id'];$row['revision']=(string)$row['revision'];}unset($row);
  foreach($events as &$event){$event['action_id']=(string)$event['action_id'];$event['revision']=(string)$event['revision'];}unset($event);
  $matching=$type==='all'?array_sum($counts):$counts[$type];
  json_response(['counts'=>$counts,'matching'=>$matching,'actions'=>$rows,'events'=>$events,'list_truncated'=>$matching>count($rows),'event_history_truncated'=>$eventTruncated,'limit'=>$limit,'event_limit'=>500,'agent_labels'=>$agents,'no_automatic_actions'=>true]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['action_id']??null,FILTER_VALIDATE_INT);
 $revision=filter_var($d['expected_revision']??null,FILTER_VALIDATE_INT);
 $type=$d['owner_type']??null;
 $label=is_string($d['owner_label']??null)?trim($d['owner_label']):null;
 $notes=is_string($d['notes']??null)?trim($d['notes']):'';
 $validLabel=$label!==null&&(($type==='unassigned'&&$label==='')||($type==='agent'&&in_array($label,$agents,true))||($type==='team'&&strlen($label)>=1&&strlen($label)<=100&&preg_match('/^[^\p{C}]+$/uD',$label)===1));
 if($id===false||$id<1||$revision===false||$revision<0||!in_array($type,$types,true)||!$validLabel||strlen($notes)<10||strlen($notes)>1000||($d['confirmation']??'')!=='UPDATE_AUDIT_ASSIGNMENT')
  json_response(['error'=>'Valid action, revision, responsibility label, reason (10-1000 bytes) and confirmation required'],422);
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT status FROM production_audit_risk_actions WHERE id=? FOR UPDATE');$q->execute([$id]);$status=$q->fetchColumn();
 if($status===false){$pdo->rollBack();json_response(['error'=>'Action not found'],404);}
 if(!in_array($status,['open','in_progress'],true)){$pdo->rollBack();json_response(['error'=>'Only pending actions can be assigned'],409);}
 $q=$pdo->prepare('SELECT owner_type,owner_label,revision FROM production_audit_action_assignments WHERE action_id=? FOR UPDATE');$q->execute([$id]);$previous=$q->fetch(PDO::FETCH_ASSOC)?:['owner_type'=>'unassigned','owner_label'=>'','revision'=>0];
 if((int)$previous['revision']!==$revision){$pdo->rollBack();json_response(['error'=>'Assignment changed; refresh before retrying'],409);}
 if($previous['owner_type']===$type&&$previous['owner_label']===$label){$pdo->rollBack();json_response(['error'=>'Assignment unchanged'],409);}
 $next=$revision+1;
 $q=$pdo->prepare('INSERT INTO production_audit_action_assignments(action_id,owner_type,owner_label,revision,updated_at) VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE owner_type=VALUES(owner_type),owner_label=VALUES(owner_label),revision=VALUES(revision),updated_at=UTC_TIMESTAMP()');
 $q->execute([$id,$type,$label,$next]);
 $q=$pdo->prepare('INSERT INTO production_audit_action_assignment_events(action_id,revision,previous_owner_type,previous_owner_label,new_owner_type,new_owner_label,notes,recorded_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP())');
 $q->execute([$id,$next,$previous['owner_type'],$previous['owner_label'],$type,$label,$notes]);
 $pdo->commit();json_response(['action_id'=>(string)$id,'owner_type'=>$type,'owner_label'=>$label,'revision'=>(string)$next,'no_automatic_actions'=>true]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
