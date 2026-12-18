<?php
declare(strict_types=1);
/** Phase 76: CLI-only read-only worker concurrency diagnostics. */
if(PHP_SAPI!=='cli'){http_response_code(403);exit(1);}
require_once __DIR__.'/../../config/database.php';
try{
 $pdo=db();
 $q=$pdo->query("SELECT status,COUNT(*) AS n FROM orchestrator_tasks GROUP BY status");
 $counts=[];
 foreach($q->fetchAll() as $row){$counts[$row['status']]=(int)$row['n'];}
 $q=$pdo->query("SELECT COUNT(*) FROM orchestrator_tasks WHERE status='queued' AND attempts>=max_attempts");
 $exhausted=(int)$q->fetchColumn();
 $q=$pdo->query("SELECT COUNT(*) FROM orchestrator_tasks WHERE status='running' AND updated_at < DATE_SUB(NOW(),INTERVAL 30 MINUTE)");
 $stalled=(int)$q->fetchColumn();
 $q=$pdo->query("SELECT COUNT(*) FROM (SELECT task_id FROM orchestrator_events WHERE event_type='completed' GROUP BY task_id HAVING COUNT(*)>1) duplicates");
 $duplicateCompletionEvents=(int)$q->fetchColumn();
 $report=['check'=>'worker_concurrency_read_only','counts'=>$counts,'queued_exhausted'=>$exhausted,
 'possibly_stalled_running'=>$stalled,'duplicate_completion_event_tasks'=>$duplicateCompletionEvents,
 'passed'=>$duplicateCompletionEvents===0,'no_writes'=>true,
 'note'=>'Duplicate completion events are indicators, not proof of duplicate AI calls; stalled tasks require manual inspection.'];
 echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),PHP_EOL;
 exit($duplicateCompletionEvents>0?1:0);
}catch(Throwable $e){
 fwrite(STDERR,json_encode(['check'=>'worker_concurrency_read_only','passed'=>false,
 'error'=>'MySQL connection or schema unavailable; inspect local logs','no_writes'=>true]),PHP_EOL);
 exit(2);
}
