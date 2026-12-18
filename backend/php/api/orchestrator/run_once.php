<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../services/ai_agents.php';
require_once __DIR__ . '/../../services/quality_agent.php';
require_method('POST');
require_write_token();
try {
 $pdo=db();
 $pdo->beginTransaction();
 $row=$pdo->query("SELECT t.id,t.project_id,t.topic,t.format_type,t.agent,t.attempts,t.max_attempts FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id WHERE t.status='queued' AND t.attempts<t.max_attempts AND (p.channel_id IS NULL OR (c.enabled=1 AND COALESCE(pc.paused,0)=0)) ORDER BY t.id ASC LIMIT 1 FOR UPDATE")->fetch();
 if (!$row) { $pdo->commit(); json_response(['status'=>'idle','message'=>'No queued tasks']); }
 $id=(int)$row['id'];
 $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='running',attempts=attempts+1 WHERE id=? AND status='queued'");
 $stmt->execute([$id]);
 if($stmt->rowCount()!==1){$pdo->rollBack();json_response(['status'=>'conflict','message'=>'Task claim lost; retry later'],409);}
 $pdo->commit();
 try {
  $agent=$row['agent'];$topic=$row['topic'];$format=$row['format_type'];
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
   $result=generate_agent_draft('script',$topic,$format,$profile,$revisionFeedback);
   $next='seo';
  } elseif ($agent==='seo') {
   $result=generate_agent_draft('seo',$topic,$format,$profile,$revisionFeedback);
  } else { throw new RuntimeException('Agent execution is not available'); }
  $pdo->beginTransaction();
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='awaiting_review',result_json=?,error_message=NULL WHERE id=? AND status='running'");
  $stmt->execute([json_encode($result,JSON_THROW_ON_ERROR),$id]);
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
   $insert=$pdo->prepare('INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,?,?,?)');
   $insert->execute([(int)$row['project_id'],$next,$topic,$format]);
   $nextId=(int)$pdo->lastInsertId();
   $event->execute([$nextId,'handoff','Queued by task #'.$id.' after '.$agent]);
  }
  $pdo->commit();
  json_response(['task_id'=>$id,'agent'=>$agent,'status'=>'awaiting_review','result'=>$result,
   'next_agent'=>$next,'next_task_id'=>$nextId,'quality'=>$quality,'publishing_enabled'=>false]);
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
