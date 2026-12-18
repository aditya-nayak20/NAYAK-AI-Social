<?php
declare(strict_types=1);
/** Phase 122: unified local read-only review management dashboard. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
require_once __DIR__.'/../../lib/audit_action_csv.php';
$channelRaw=$_GET['channel_id']??'';
$channel=$channelRaw===''?null:filter_var($channelRaw,FILTER_VALIDATE_INT);
$format=$_GET['format']??'json';
$maxLimit=$format==='csv'?2000:200;
$limit=filter_var($_GET['limit']??($format==='csv'?1000:50),FILTER_VALIDATE_INT);
$status=$_GET['status']??'pending';
$priority=$_GET['priority']??'all';
$owner=$_GET['owner_type']??'all';
$deadline=$_GET['deadline_state']??'all';
$escalated=$_GET['escalated']??'all';
$statusValues=['open','in_progress','completed','dismissed'];
$priorityValues=['low','normal','high','urgent'];
$ownerValues=['unassigned','team','agent'];
$deadlineValues=['unscheduled','scheduled','due_soon','overdue','closed'];
if(($channel!==null&&($channel===false||$channel<1))||$limit===false||$limit<1||$limit>$maxLimit||!in_array($format,['json','csv','summary_csv'],true)||
 !in_array($status,array_merge(['all','pending'],$statusValues),true)||!in_array($priority,array_merge(['all'],$priorityValues),true)||
 !in_array($owner,array_merge(['all'],$ownerValues),true)||!in_array($deadline,array_merge(['all'],$deadlineValues),true)||!in_array($escalated,['all','0','1'],true))
 json_response(['error'=>'Invalid channel_id, filters, format or limit (JSON 1-200, CSV 1-2000)'],422);
try{
 $pdo=db();
 $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
 $pdo->beginTransaction();
 $now=(string)$pdo->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
 $base="SELECT a.id,a.channel_id,c.name AS channel_name,a.recommendation_code,a.status,a.created_at,a.updated_at,
 COALESCE(p.priority,'normal') AS priority,COALESCE(p.escalated,0) AS escalated,
 COALESCE(s.owner_type,'unassigned') AS owner_type,COALESCE(s.owner_label,'') AS owner_label,
 d.due_at,COALESCE(d.reminder_hours,0) AS reminder_hours,
 CASE WHEN a.status IN ('completed','dismissed') THEN 'closed'
 WHEN d.due_at IS NULL THEN 'unscheduled'
 WHEN d.due_at<=? THEN 'overdue'
 WHEN d.reminder_hours>0 AND TIMESTAMPDIFF(SECOND,?,d.due_at)<=d.reminder_hours*3600 THEN 'due_soon'
 ELSE 'scheduled' END AS deadline_state
 FROM production_audit_risk_actions a JOIN channels c ON c.id=a.channel_id
 LEFT JOIN production_audit_action_priority p ON p.action_id=a.id
 LEFT JOIN production_audit_action_assignments s ON s.action_id=a.id
 LEFT JOIN production_audit_action_deadlines d ON d.action_id=a.id WHERE 1=1";
 $params=[$now,$now];
 if($channel!==null){$base.=' AND a.channel_id=?';$params[]=$channel;}
 if($status==='pending')$base.=" AND a.status IN ('open','in_progress')";
 elseif($status!=='all'){$base.=' AND a.status=?';$params[]=$status;}
 $conditions=[];
 if($priority!=='all'){$conditions[]='priority=?';$params[]=$priority;}
 if($owner!=='all'){$conditions[]='owner_type=?';$params[]=$owner;}
 if($deadline!=='all'){$conditions[]='deadline_state=?';$params[]=$deadline;}
 if($escalated!=='all'){$conditions[]='escalated=?';$params[]=(int)$escalated;}
 $scope=' FROM ('.$base.') x'.($conditions?' WHERE '.implode(' AND ',$conditions):'');
 $q=$pdo->prepare('SELECT status,priority,owner_type,deadline_state,escalated,COUNT(*) AS total'.$scope.' GROUP BY status,priority,owner_type,deadline_state,escalated');
 $q->execute($params);
 $summary=['total'=>0,'status'=>array_fill_keys($statusValues,0),'priority'=>array_fill_keys($priorityValues,0),'owner_type'=>array_fill_keys($ownerValues,0),'deadline_state'=>array_fill_keys($deadlineValues,0),'escalated'=>0,'pending_escalated'=>0];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
  $n=(int)$row['total'];$summary['total']+=$n;
  foreach(['status','priority','owner_type','deadline_state'] as $field)$summary[$field][$row[$field]]+=$n;
  if((int)$row['escalated']===1){$summary['escalated']+=$n;if(in_array($row['status'],['open','in_progress'],true))$summary['pending_escalated']+=$n;}
 }
 $filters=['channel_id'=>$channel,'status'=>$status,'priority'=>$priority,'owner_type'=>$owner,'deadline_state'=>$deadline,'escalated'=>$escalated];
 if($format==='summary_csv'){
  $pdo->commit();
  $export=[['metadata','as_of_utc',$now],['metadata','matching_total',$summary['total']],['metadata','pending_escalated',$summary['pending_escalated']],['metadata','total_escalation_markers',$summary['escalated']]];
  foreach($filters as $key=>$value)$export[]=['filter',$key,$value??'all'];
  foreach(['status','priority','owner_type','deadline_state'] as $field)foreach($summary[$field] as $key=>$count)$export[]=[$field,$key,$count];
  audit_send_csv('audit-action-summary.csv',['dimension','item','value'],$export,$summary['total'],false);
 }
 $order=" ORDER BY CASE WHEN status IN ('open','in_progress') THEN 0 ELSE 1 END,
 CASE deadline_state WHEN 'overdue' THEN 0 WHEN 'due_soon' THEN 1 ELSE 2 END,
 escalated DESC,CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'normal' THEN 2 ELSE 1 END DESC,
 CASE WHEN due_at IS NULL THEN 1 ELSE 0 END,due_at ASC,created_at ASC,id ASC LIMIT ";
 $q=$pdo->prepare('SELECT *'.$scope.$order.(int)$limit);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
 $pdo->commit();
 if($format==='csv'){
  $export=[];$truncated=$summary['total']>count($rows);
  foreach($rows as $row)$export[]=[$now,$summary['total'],count($rows),$truncated,audit_csv_id($row['id']),audit_csv_id($row['channel_id']),$row['channel_name'],$row['recommendation_code'],$row['status'],$row['priority'],(int)$row['escalated'],$row['owner_type'],$row['owner_label'],$row['deadline_state'],$row['due_at'],$row['reminder_hours'],$row['created_at'],$row['updated_at']];
  audit_send_csv('audit-actions.csv',['as_of_utc','matching_total','exported_rows','truncated','action_id','channel_id','channel_name','recommendation_code','status','priority','escalated','owner_type','owner_label','deadline_state','due_at_utc','reminder_hours','created_at','tracker_updated_at'],$export,$summary['total'],$truncated);
 }
 foreach($rows as &$row){$row['id']=(string)$row['id'];$row['channel_id']=(string)$row['channel_id'];$row['escalated']=(bool)$row['escalated'];}unset($row);
 json_response(['summary'=>$summary,'actions'=>$rows,'as_of_utc'=>$now,'limit'=>$limit,'list_truncated'=>$summary['total']>count($rows),'filters'=>$filters,'read_only'=>true,'no_automatic_actions'=>true,'note'=>'Self-reported manual review metadata; not verified compliance or publishing approval. Deadline overdue differs from age-based overdue.']);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}

