<?php
declare(strict_types=1);
/** Phase 124: local descriptive analytics of manual review records. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$raw=$_GET['channel_id']??'';
$channel=$raw===''?null:filter_var($raw,FILTER_VALIDATE_INT);
$days=filter_var($_GET['days']??30,FILTER_VALIDATE_INT);
if(($channel!==null&&($channel===false||$channel<1))||$days===false||$days<1||$days>90)
 json_response(['error'=>'Invalid channel_id or days (1-90)'],422);
try{
 $pdo=db();
 $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
 $pdo->beginTransaction();
 $clock=$pdo->query('SELECT UTC_TIMESTAMP() AS utc_now,CURRENT_TIMESTAMP() AS db_now')->fetch(PDO::FETCH_ASSOC);
 $now=$clock['utc_now'];$dbNow=$clock['db_now'];
 // Treat the database clock as a calendar, not a conversion to UTC.
 $today=new DateTimeImmutable(substr($dbNow,0,10),new DateTimeZone('UTC'));
 $start=$today->modify('-'.($days-1).' days')->format('Y-m-d').' 00:00:00';
 $channelWhere=$channel===null?'':' AND a.channel_id=?';
 $channelParams=$channel===null?[]:[$channel];
 $statusSql="SELECT a.status, CASE WHEN d.due_at IS NULL THEN 'unscheduled'
 WHEN d.due_at<=? THEN 'overdue'
 WHEN d.reminder_hours>0 AND TIMESTAMPDIFF(SECOND,?,d.due_at)<=d.reminder_hours*3600 THEN 'due_soon'
 ELSE 'scheduled' END AS deadline_state,COUNT(*) AS total
 FROM production_audit_risk_actions a LEFT JOIN production_audit_action_deadlines d ON d.action_id=a.id WHERE 1=1";
 $q=$pdo->prepare($statusSql.$channelWhere.' GROUP BY a.status,deadline_state');
 $q->execute(array_merge([$now,$now],$channelParams));
 $statuses=['open'=>0,'in_progress'=>0,'completed'=>0,'dismissed'=>0];
 $deadlines=['unscheduled'=>0,'scheduled'=>0,'due_soon'=>0,'overdue'=>0];
 $completedWithDeadline=0;$dismissedWithDeadline=0;
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
  $n=(int)$row['total'];$statuses[$row['status']]+=$n;
  if(in_array($row['status'],['open','in_progress'],true))$deadlines[$row['deadline_state']]+=$n;
  elseif($row['deadline_state']!=='unscheduled'){
   if($row['status']==='completed')$completedWithDeadline+=$n;
   elseif($row['status']==='dismissed')$dismissedWithDeadline+=$n;
  }
 }
 $total=array_sum($statuses);$pending=$statuses['open']+$statuses['in_progress'];
 $datedPending=$pending-$deadlines['unscheduled'];
 $percent=fn(int $n,int $d):?float=>$d?round(100*$n/$d,1):null;
 $summary=['total'=>$total,'pending'=>$pending,'status'=>$statuses,'completion_share_percent'=>$percent($statuses['completed'],$total),'closed_share_percent'=>$percent($statuses['completed']+$statuses['dismissed'],$total)];
 $deadlineSummary=['pending_states'=>$deadlines,'pending_with_deadline'=>$datedPending,'overdue_share_of_dated_pending_percent'=>$percent($deadlines['overdue'],$datedPending),'completed_with_current_deadline'=>$completedWithDeadline,'dismissed_with_current_deadline'=>$dismissedWithDeadline];
 $workSql="SELECT COALESCE(s.owner_type,'unassigned') AS owner_type,COALESCE(s.owner_label,'') AS owner_label,
 COUNT(*) AS pending,COALESCE(SUM(CASE WHEN a.status='in_progress' THEN 1 ELSE 0 END),0) AS in_progress,
 COALESCE(SUM(CASE WHEN d.due_at IS NOT NULL AND d.due_at<=? THEN 1 ELSE 0 END),0) AS overdue
 FROM production_audit_risk_actions a LEFT JOIN production_audit_action_assignments s ON s.action_id=a.id
 LEFT JOIN production_audit_action_deadlines d ON d.action_id=a.id WHERE a.status IN ('open','in_progress')";
 $q=$pdo->prepare($workSql.$channelWhere." GROUP BY COALESCE(s.owner_type,'unassigned'),COALESCE(s.owner_label,'') ORDER BY pending DESC,owner_type,owner_label LIMIT 101");
 $q->execute(array_merge([$now],$channelParams));$workload=$q->fetchAll(PDO::FETCH_ASSOC);
 $workTruncated=count($workload)>100;if($workTruncated)array_pop($workload);
 foreach($workload as &$row)foreach(['pending','in_progress','overdue'] as $field)$row[$field]=(int)$row[$field];unset($row);
 $series=[];
 for($i=$days-1;$i>=0;$i--){$date=$today->modify('-'.$i.' days')->format('Y-m-d');$series[$date]=['date'=>$date,'created'=>0,'entered_pending'=>0,'left_pending'=>0,'reopened_events'=>0,'completed_events'=>0,'dismissed_events'=>0,'net_pending_flow'=>0];}
 $q=$pdo->prepare('SELECT DATE(a.created_at) AS day,COUNT(*) AS total FROM production_audit_risk_actions a WHERE a.created_at>=? AND a.created_at<=?'.$channelWhere.' GROUP BY DATE(a.created_at)');
 $q->execute(array_merge([$start,$dbNow],$channelParams));
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)if(isset($series[$row['day']]))$series[$row['day']]['created']=(int)$row['total'];
 $flowSql="SELECT DATE(e.recorded_at) AS day,
 SUM(CASE WHEN e.new_status IN ('open','in_progress') AND (e.previous_status IS NULL OR e.previous_status NOT IN ('open','in_progress')) THEN 1 ELSE 0 END) AS entered_pending,
 SUM(CASE WHEN e.previous_status IN ('open','in_progress') AND e.new_status IN ('completed','dismissed') THEN 1 ELSE 0 END) AS left_pending,
 SUM(CASE WHEN e.previous_status IN ('completed','dismissed') AND e.new_status IN ('open','in_progress') THEN 1 ELSE 0 END) AS reopened_events,
 SUM(CASE WHEN e.new_status='completed' THEN 1 ELSE 0 END) AS completed_events,
 SUM(CASE WHEN e.new_status='dismissed' THEN 1 ELSE 0 END) AS dismissed_events
 FROM production_audit_risk_action_events e JOIN production_audit_risk_actions a ON a.id=e.action_id WHERE e.recorded_at>=? AND e.recorded_at<=?";
 $q=$pdo->prepare($flowSql.$channelWhere.' GROUP BY DATE(e.recorded_at)');
 $q->execute(array_merge([$start,$dbNow],$channelParams));
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
  $date=$row['day'];if(!isset($series[$date]))continue;
  foreach(['entered_pending','left_pending','reopened_events','completed_events','dismissed_events'] as $field)$series[$date][$field]=(int)$row[$field];
  $series[$date]['net_pending_flow']=$series[$date]['entered_pending']-$series[$date]['left_pending'];
 }
 $pdo->commit();
 json_response(['channel_id'=>$channel,'days'=>$days,'as_of_utc'=>$now,'trend_clock_db'=>$dbNow,'trend_start_db'=>$start,'summary'=>$summary,'deadlines'=>$deadlineSummary,'workload'=>$workload,'workload_truncated'=>$workTruncated,'workload_limit'=>100,'daily'=>array_values($series),'read_only'=>true,'no_automatic_actions'=>true,'note'=>'Current measures cover all records in channel scope. Daily trends count recorded events, not unique completed actions or reconstructed backlog; database calendar dates are not guaranteed UTC. Deadline metrics describe current deadlines, not verified historical on-time completion.']);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
