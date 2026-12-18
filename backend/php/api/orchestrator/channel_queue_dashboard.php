<?php
declare(strict_types=1);
/** Phase 81: read-only round-robin channel queue snapshot. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $cursor=$pdo->query("SELECT last_channel_id,updated_at FROM orchestrator_channel_dispatch_cursor WHERE id=1")->fetch(PDO::FETCH_ASSOC);
 if(!$cursor)json_response(['error'=>'Dispatch cursor unavailable; apply migration 023'],503);
 $q=$pdo->query("SELECT c.id AS channel_id,c.name AS channel_name,c.enabled,COALESCE(pc.paused,0) AS paused,
 COUNT(t.id) AS queued_total,
 COALESCE(SUM(CASE WHEN t.id IS NOT NULL AND t.attempts<t.max_attempts THEN 1 ELSE 0 END),0) AS eligible_queued,
 COALESCE(SUM(CASE WHEN t.id IS NOT NULL AND t.attempts>=t.max_attempts THEN 1 ELSE 0 END),0) AS exhausted_queued,
 MIN(CASE WHEN t.attempts<t.max_attempts THEN t.id ELSE NULL END) AS oldest_eligible_task_id
 FROM channels c LEFT JOIN channel_production_controls pc ON pc.channel_id=c.id
 LEFT JOIN projects p ON p.channel_id=c.id
 LEFT JOIN orchestrator_tasks t ON t.project_id=p.id AND t.status='queued'
 GROUP BY c.id,c.name,c.enabled,pc.paused ORDER BY c.id ASC");
 $rows=$q->fetchAll(PDO::FETCH_ASSOC);$channels=[];
 $last=(int)$cursor['last_channel_id'];$next=null;
 foreach($rows as $r){
  $eligible=(int)$r['eligible_queued'];$active=(int)$r['enabled']===1&&(int)$r['paused']===0;
  $channels[]=['channel_id'=>(int)$r['channel_id'],'channel_name'=>$r['channel_name'],
   'enabled'=>(bool)$r['enabled'],'paused'=>(bool)$r['paused'],'queued_total'=>(int)$r['queued_total'],
   'eligible_queued'=>$eligible,'exhausted_queued'=>(int)$r['exhausted_queued'],
   'oldest_eligible_task_id'=>$r['oldest_eligible_task_id']===null?null:(int)$r['oldest_eligible_task_id'],
   'dispatch_eligible'=>$active&&$eligible>0];
  if($active&&$eligible>0&&($next===null||((int)$r['channel_id']>$last&&$next['channel_id']<=$last))) {
   $next=['channel_id'=>(int)$r['channel_id'],'channel_name'=>$r['channel_name']];
  }
 }
 // Choose the first eligible channel strictly after the cursor; otherwise wrap to lowest eligible ID.
 $eligible=array_values(array_filter($channels,static fn(array $c):bool=>$c['dispatch_eligible']));
 $next=null;
 foreach($eligible as $c){if($c['channel_id']>$last){$next=['channel_id'=>$c['channel_id'],'channel_name'=>$c['channel_name']];break;}}
 if($next===null&&$eligible){$next=['channel_id'=>$eligible[0]['channel_id'],'channel_name'=>$eligible[0]['channel_name']];}
 json_response(['last_channel_id'=>$last,'cursor_updated_at'=>$cursor['updated_at'],
  'predicted_next_channel'=>$next,'channels'=>$channels,'read_only'=>true,
  'note'=>'Predicted next channel is a snapshot, not a reservation; concurrent workers and newly queued tasks can change actual selection. Unassigned project tasks are not included in this channel list.']);
}catch(Throwable $e){server_error($e);}
