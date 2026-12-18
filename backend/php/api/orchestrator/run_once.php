<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
require_once __DIR__.'/../../services/task_execution_activity.php';
require_once __DIR__ . '/../../services/ai_agents.php';
require_once __DIR__ . '/../../services/quality_agent.php';
require_method('POST');
require_write_token();
try {
 $pdo=db();
 $pdo->beginTransaction();
 // Lock the single dispatch cursor first so concurrent HTTP workers cannot select the same round-robin slot.
 $cursor=$pdo->query("SELECT last_channel_id FROM orchestrator_channel_dispatch_cursor WHERE id=1 FOR UPDATE")->fetchColumn();
 if($cursor===false)throw new RuntimeException('Dispatch cursor missing; run migration 023');
 $lastChannel=(int)$cursor;
 $pick=$pdo->prepare("SELECT t.id,t.project_id,t.topic,t.format_type,t.agent,t.attempts,t.max_attempts,COALESCE(p.channel_id,0) AS dispatch_channel_id FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id LEFT JOIN channel_agent_queue_policies pol ON pol.channel_id=p.channel_id WHERE t.status='queued' AND t.attempts<t.max_attempts AND (p.channel_id IS NULL OR (c.enabled=1 AND COALESCE(pc.paused,0)=0)) AND (p.channel_id IS NULL OR (SELECT COUNT(*) FROM orchestrator_tasks rt JOIN projects rp ON rp.id=rt.project_id WHERE rp.channel_id=p.channel_id AND rt.status='running')<COALESCE(pol.max_running,1)) ORDER BY CASE COALESCE(pol.priority,'normal') WHEN 'high' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END ASC, CASE WHEN COALESCE(p.channel_id,0)>? THEN 0 ELSE 1 END ASC, COALESCE(p.channel_id,0) ASC,t.id ASC LIMIT 1 FOR UPDATE");
 $pick->execute([$lastChannel]);
 $row=$pick->fetch();
 if (!$row) { $pdo->commit(); json_response(['status'=>'idle','message'=>'No queued tasks']); }
 $id=(int)$row['id'];
 $executionToken=bin2hex(random_bytes(16));
 $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='running',attempts=attempts+1,execution_token=?,execution_started_at=UTC_TIMESTAMP(),execution_activity_at=UTC_TIMESTAMP(),execution_stage='claimed' WHERE id=? AND status='queued'");
 $stmt->execute([$executionToken,$id]);
 if($stmt->rowCount()!==1){$pdo->rollBack();json_response(['status'=>'conflict','message'=>'Task claim lost; retry later'],409);}
 $advance=$pdo->prepare("UPDATE orchestrator_channel_dispatch_cursor SET last_channel_id=? WHERE id=1");
 $advance->execute([(int)$row['dispatch_channel_id']]);
 $pdo->commit();
 try {
  $agent=$row['agent'];$topic=$row['topic'];$format=$row['format_type'];
  if(!record_task_execution_activity($pdo,$id,$executionToken,'preparing'))throw new RuntimeException('Task execution ownership lost');
  $profileStmt=$pdo->prepare('SELECT cp.niche,cp.language,cp.video_format,cp.voice_language,cp.scene_seconds,cp.content_instructions FROM projects p LEFT JOIN channel_ai_profiles cp ON cp.channel_id=p.channel_id WHERE p.id=?');
  $profileStmt->execute([(int)$row['project_id']]);
  $profile=$profileStmt->fetch()?:[];
  $profile=['niche'=>($profile['niche']??null)?:'General','language'=>($profile['language']??null)?:'Hindi',
   'content_instructions'=>($profile['content_instructions']??null)?:'',
   'voice_language'=>($profile['voice_language']??null)?:'hi','scene_seconds'=>($profile['scene_seconds']??null)?:5];
  $revisionStmt=$pdo->prepare('SELECT feedback FROM orchestrator_quality_revisions WHERE revision_task_id=?');
  $revisionStmt->execute([$id]);
  $revisionFeedback=(string)($revisionStmt->fetchColumn()?:'');
  $next=null;
  if ($agent==='planner') {
   $result=['topic'=>$topic,'format'=>$format,'outline'=>['Hook','Key points','Conclusion'],'note'=>'Research and verify claims before publishing','channel_profile'=>$profile];
   $next='script';
  } elseif ($agent==='script') {
   if(!record_task_execution_activity($pdo,$id,$executionToken,'provider_call'))throw new RuntimeException('Task execution ownership lost');
   $result=generate_agent_draft('script',$topic,$format,$profile,$revisionFeedback);
   if(!record_task_execution_activity($pdo,$id,$executionToken,'provider_returned'))throw new RuntimeException('Task execution ownership lost');
   $next='seo';
  } elseif ($agent==='seo') {
   if(!record_task_execution_activity($pdo,$id,$executionToken,'provider_call'))throw new RuntimeException('Task execution ownership lost');
   $result=generate_agent_draft('seo',$topic,$format,$profile,$revisionFeedback);
   if(!record_task_execution_activity($pdo,$id,$executionToken,'provider_returned'))throw new RuntimeException('Task execution ownership lost');
  } else { throw new RuntimeException('Agent execution is not available'); }
  if(!record_task_execution_activity($pdo,$id,$executionToken,'saving'))throw new RuntimeException('Task execution ownership lost');
  $pdo->beginTransaction();
  // Fencing: only the exact worker attempt may commit results.
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='awaiting_review',result_json=?,error_message=NULL,execution_token=NULL WHERE id=? AND status='running' AND execution_token=?");
  $stmt->execute([json_encode($result,JSON_THROW_ON_ERROR),$id,$executionToken]);
  if ($stmt->rowCount()!==1) throw new RuntimeException('Task status changed during execution');
  $event=$pdo->prepare('INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,?,?)');
  $event->execute([$id,'completed',$agent.' draft completed; review required']);
  $quality=null;
  if(in_array($agent,['script','seo'],true)){
   $quality=quality_check($agent,(string)($result['draft']??''));
   $saveQuality=$pdo->prepare("INSERT INTO orchestrator_quality_reviews(task_id,status,score,warnings_json) VALUES(?,'needs_review',?,?)");
   $saveQuality->execute([$id,$quality['score'],json_encode($quality['warnings'],JSON_THROW_ON_ERROR)]);
   $event->execute([$id,'quality_checked','Automatic heuristic scan completed; human review required']);
  }
  $nextId=null;
  if ($next!==null) {
   // The running source task is already claimed exclusively. A unique receipt
   // prevents duplicate child tasks if future recovery paths replay a handoff.
   $receipt=$pdo->prepare('SELECT child_task_id,child_agent FROM orchestrator_task_handoffs WHERE source_task_id=? FOR UPDATE');
   $receipt->execute([$id]);$previous=$receipt->fetch();
   if($previous){
    if($previous['child_agent']!==$next)throw new RuntimeException('Handoff agent mismatch');
    $nextId=(int)$previous['child_task_id'];
   }else{
    assert_channel_queue_capacity($pdo,(int)$row['project_id']);
    $insert=$pdo->prepare('INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,?,?,?)');
    $insert->execute([(int)$row['project_id'],$next,$topic,$format]);
    $nextId=(int)$pdo->lastInsertId();
    $link=$pdo->prepare('INSERT INTO orchestrator_task_handoffs(source_task_id,child_task_id,child_agent) VALUES(?,?,?)');
    $link->execute([$id,$nextId,$next]);
    $event->execute([$nextId,'handoff','Queued by task #'.$id.' after '.$agent]);
   }
  }
  $pdo->commit();
  json_response(['task_id'=>$id,'agent'=>$agent,'status'=>'awaiting_review','result'=>$result,
   'next_agent'=>$next,'next_task_id'=>$nextId,'quality'=>$quality,'publishing_enabled'=>false]);
 } catch(Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  error_log('[NAYAK Orchestrator] '.$e->getMessage());
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='failed',execution_token=NULL,error_message='Task failed; inspect server logs' WHERE id=? AND status='running' AND execution_token=?");
  $stmt->execute([$id,$executionToken]);
  if($stmt->rowCount()===1){
   $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'failed','Task failed')");
   $event->execute([$id]);
  }
  if($stmt->rowCount()!==1)json_response(['task_id'=>$id,'status'=>'ownership_lost','message'=>'Task changed or was quarantined; stale worker cannot overwrite result','publishing_enabled'=>false],409);
  json_response(['task_id'=>$id,'status'=>'failed'],500);
 }
} catch(Throwable $e) {
 if (isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack();
 server_error($e);
}
