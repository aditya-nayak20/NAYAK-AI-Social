<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();
try {
 $pdo=db();$pdo->beginTransaction();
 $row=$pdo->query("SELECT id,topic,format_type,agent,attempts,max_attempts FROM orchestrator_tasks WHERE status='queued' ORDER BY id ASC LIMIT 1 FOR UPDATE")->fetch();
 if (!$row){$pdo->commit();json_response(['status'=>'idle','message'=>'No queued tasks']);}
 $id=(int)$row['id'];
 $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='running',attempts=attempts+1 WHERE id=?");
 $stmt->execute([$id]);$pdo->commit();
 try {
  if ($row['agent']!=='planner') throw new RuntimeException('Agent not yet supported');
  $stages=['research','planner','script','storyboard','voice','editor','quality','seo','review'];
  $result=['topic'=>$row['topic'],'format'=>$row['format_type'],'stages'=>$stages,'next_action'=>'Review plan and generate script manually','publishing_enabled'=>false];
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='awaiting_review',result_json=?,error_message=NULL WHERE id=? AND status='running'");
  $stmt->execute([json_encode($result,JSON_THROW_ON_ERROR),$id]);
  $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'completed','Planning completed; human review required')");
  $event->execute([$id]);
  json_response(['task_id'=>$id,'status'=>'awaiting_review','plan'=>$result]);
 } catch(Throwable $e) {
  error_log('[NAYAK Orchestrator] '.$e->getMessage());
  $stmt=$pdo->prepare("UPDATE orchestrator_tasks SET status='failed',error_message='Task execution failed' WHERE id=?");
  $stmt->execute([$id]);
  $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'failed','Task execution failed')");
  $event->execute([$id]);
  json_response(['task_id'=>$id,'status'=>'failed'],500);
 }
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
