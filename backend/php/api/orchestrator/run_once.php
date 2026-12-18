<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');
require_write_token();
try {
 $pdo=db();
 $pdo->beginTransaction();
 $row=$pdo->query("SELECT id,project_id,topic,format_type,agent,attempts,max_attempts FROM orchestrator_tasks WHERE status='queued' ORDER BY id ASC LIMIT 1 FOR UPDATE")->fetch();
 if (!$row) { $pdo->commit(); json_response(['status'=>'idle','message'=>'No queued tasks']); }
 $id=(int)$row['id'];
 $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='running',attempts=attempts+1 WHERE id=? AND status='queued'");
 $stmt->execute([$id]);
 $pdo->commit();
 try {
  $agent=$row['agent'];$topic=$row['topic'];$format=$row['format_type'];
  $next=null;
  if ($agent==='planner') {
   $result=['topic'=>$topic,'format'=>$format,'outline'=>['Hook','Key points','Conclusion'],'note'=>'Research and verify claims before publishing'];
   $next='script';
  } elseif ($agent==='script') {
   $result=['title'=>$topic,'hook'=>'Introduce the topic: '.$topic,
     'body'=>'DRAFT ONLY: Write and fact-check the main explanation about '.$topic,
     'closing'=>'Summarize the key takeaway.','review_required'=>true];
   $next='seo';
  } elseif ($agent==='seo') {
   $result=['suggested_title'=>mb_substr($topic,0,100),
     'suggested_description'=>'Draft description about '.$topic.'. Verify facts and edit before publishing.',
     'review_required'=>true];
  } else { throw new RuntimeException('Agent execution is not available'); }
  $pdo->beginTransaction();
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='awaiting_review',result_json=?,error_message=NULL WHERE id=? AND status='running'");
  $stmt->execute([json_encode($result,JSON_THROW_ON_ERROR),$id]);
  if ($stmt->rowCount()!==1) throw new RuntimeException('Task status changed during execution');
  $event=$pdo->prepare('INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,?,?)');
  $event->execute([$id,'completed',$agent.' draft completed; review required']);
  $nextId=null;
  if ($next!==null) {
   $insert=$pdo->prepare('INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,?,?,?)');
   $insert->execute([(int)$row['project_id'],$next,$topic,$format]);
   $nextId=(int)$pdo->lastInsertId();
   $event->execute([$nextId,'handoff','Queued by task #'.$id.' after '.$agent]);
  }
  $pdo->commit();
  json_response(['task_id'=>$id,'agent'=>$agent,'status'=>'awaiting_review','result'=>$result,
   'next_agent'=>$next,'next_task_id'=>$nextId,'publishing_enabled'=>false]);
 } catch(Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  error_log('[NAYAK Orchestrator] '.$e->getMessage());
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='failed',error_message='Task failed; inspect server logs' WHERE id=? AND status='running'");
  $stmt->execute([$id]);
  $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'failed','Task failed')");
  $event->execute([$id]);
  json_response(['task_id'=>$id,'status'=>'failed'],500);
 }
} catch(Throwable $e) {
 if (isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack();
 server_error($e);
}
