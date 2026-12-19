<?php
declare(strict_types=1);
/** Phase 125: explainable, operator-only recommendations from current manual records. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$raw=$_GET['channel_id']??'';
$channel=$raw===''?null:filter_var($raw,FILTER_VALIDATE_INT);
$limit=filter_var($_GET['sample_limit']??10,FILTER_VALIDATE_INT);
if(($channel!==null&&($channel===false||$channel<1))||$limit===false||$limit<1||$limit>25)
 json_response(['error'=>'Invalid channel_id or sample_limit (1-25)'],422);
try{
 $pdo=db();
 $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
 $pdo->beginTransaction();
 $now=(string)$pdo->query('SELECT UTC_TIMESTAMP()')->fetchColumn();
 $base="SELECT a.id,a.channel_id,c.name AS channel_name,a.recommendation_code,a.status,a.created_at,
 COALESCE(p.priority,'normal') AS priority,COALESCE(p.escalated,0) AS escalated,
 COALESCE(s.owner_type,'unassigned') AS owner_type,COALESCE(s.owner_label,'') AS owner_label,d.due_at,
 CASE WHEN d.due_at IS NULL THEN 'unscheduled'
 WHEN d.due_at<=? THEN 'overdue'
 WHEN d.reminder_hours>0 AND TIMESTAMPDIFF(SECOND,?,d.due_at)<=d.reminder_hours*3600 THEN 'due_soon'
 ELSE 'scheduled' END AS deadline_state
 FROM production_audit_risk_actions a JOIN channels c ON c.id=a.channel_id
 LEFT JOIN production_audit_action_priority p ON p.action_id=a.id
 LEFT JOIN production_audit_action_assignments s ON s.action_id=a.id
 LEFT JOIN production_audit_action_deadlines d ON d.action_id=a.id
 WHERE a.status IN ('open','in_progress')";
 $params=[$now,$now];
 if($channel!==null){$base.=' AND a.channel_id=?';$params[]=$channel;}
 $scope=' FROM ('.$base.') x';
 // Fixed predicates only; no SQL fragments from request values.
 $rules=[
  'overdue'=>['condition'=>"deadline_state='overdue'",'level'=>'review_first','title'=>'Review missed deadlines','suggestion'=>'Check the outstanding review and confirm its next step; revise the due date only with a recorded reason.'],
  'urgent'=>['condition'=>"priority='urgent'",'level'=>'review_first','title'=>'Inspect urgent actions','suggestion'=>'Confirm the urgency and review the remaining work with the responsible operator.'],
  'escalated'=>['condition'=>"escalated=1",'level'=>'review_first','title'=>'Follow up on escalated actions','suggestion'=>'Review the escalation marker and agree on a human follow-up.'],
  'due_soon'=>['condition'=>"deadline_state='due_soon'",'level'=>'review_next','title'=>'Check upcoming deadlines','suggestion'=>'Confirm that the planned review can be completed before its deadline.'],
  'unassigned'=>['condition'=>"owner_type='unassigned'",'level'=>'review_next','title'=>'Review unassigned actions','suggestion'=>'Consider a suitable responsibility label; verify availability before assigning.'],
  'unscheduled'=>['condition'=>"deadline_state='unscheduled'",'level'=>'review_next','title'=>'Consider missing deadlines','suggestion'=>'Set a realistic deadline if the review requires one. Not every action needs a deadline.'],
 ];
 $countColumns=['COUNT(*) AS pending'];
 foreach($rules as $code=>$rule)$countColumns[]='COALESCE(SUM(CASE WHEN '.$rule['condition'].' THEN 1 ELSE 0 END),0) AS '.$code;
 $q=$pdo->prepare('SELECT '.implode(',',$countColumns).$scope);$q->execute($params);
 $counts=array_map('intval',$q->fetch(PDO::FETCH_ASSOC));
 $order=" ORDER BY CASE deadline_state WHEN 'overdue' THEN 0 WHEN 'due_soon' THEN 1 ELSE 2 END,escalated DESC,
 CASE priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'normal' THEN 2 ELSE 1 END DESC,
 CASE WHEN due_at IS NULL THEN 1 ELSE 0 END,due_at ASC,created_at ASC,id ASC LIMIT ";
 $recommendations=[];
 foreach($rules as $code=>$rule){
  if($counts[$code]===0)continue;
  $q=$pdo->prepare('SELECT *'.$scope.' WHERE '.$rule['condition'].$order.(int)$limit);$q->execute($params);
  $samples=$q->fetchAll(PDO::FETCH_ASSOC);
  foreach($samples as &$row){$row['id']=(string)$row['id'];$row['channel_id']=(string)$row['channel_id'];$row['escalated']=(int)$row['escalated']===1;}unset($row);
  $recommendations[]=['code'=>$code,'level'=>$rule['level'],'title'=>$rule['title'],'suggestion'=>$rule['suggestion'],'count'=>$counts[$code],'samples'=>$samples,'samples_truncated'=>$counts[$code]>count($samples)];
 }
 $groupSql="SELECT owner_type,owner_label,COUNT(*) AS pending".$scope." WHERE owner_type IN ('team','agent') GROUP BY owner_type,owner_label";
 $q=$pdo->prepare('SELECT COUNT(*) AS groups_count,COALESCE(SUM(pending),0) AS assigned_pending FROM ('.$groupSql.') g');$q->execute($params);
 $groupStats=array_map('intval',$q->fetch(PDO::FETCH_ASSOC));
 $q=$pdo->prepare($groupSql.' ORDER BY pending DESC,owner_type,owner_label LIMIT 11');$q->execute($params);
 $groups=$q->fetchAll(PDO::FETCH_ASSOC);$workTruncated=count($groups)>10;if($workTruncated)array_pop($groups);
 foreach($groups as &$group)$group['pending']=(int)$group['pending'];unset($group);
 $top=$groups[0]??null;
 $share=$top&&$groupStats['assigned_pending']?round(100*$top['pending']/$groupStats['assigned_pending'],1):null;
 // A concentration hint, not a claim about capacity or performance.
 $concentrated=$top!==null&&$groupStats['groups_count']>=2&&$top['pending']>=5&&$top['pending']*2>=$groupStats['assigned_pending'];
 $pdo->commit();
 json_response(['as_of_utc'=>$now,'channel_id'=>$channel,'counts'=>$counts,'recommendations'=>$recommendations,'sample_limit'=>$limit,
 'workload'=>['assigned_pending'=>$groupStats['assigned_pending'],'label_groups'=>$groupStats['groups_count'],'top_groups'=>$groups,'groups_truncated'=>$workTruncated,'top_share_percent'=>$share,'concentration_hint'=>$concentrated,'suggestion'=>$concentrated?'Review the distribution of pending responsibility labels and confirm actual availability before considering reassignment.':null],
 'read_only'=>true,'no_automatic_actions'=>true,'rule_version'=>'125.1','note'=>'Deterministic review suggestions from self-reported pending action metadata; categories overlap. Responsibility labels are not verified identities or capacity measurements. No AI calls, writes, escalation, notification or publishing.']);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
