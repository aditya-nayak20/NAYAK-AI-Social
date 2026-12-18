<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../services/quality_agent.php';
try {
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $id=filter_var($_GET['task_id']??null,FILTER_VALIDATE_INT);
  if(!$id||$id<1)json_response(['error'=>'Invalid task ID'],422);
  $stmt=db()->prepare('SELECT task_id,status,score,warnings_json,checked_at,reviewed_at FROM orchestrator_quality_reviews WHERE task_id=?');
  $stmt->execute([$id]);$row=$stmt->fetch();
  if(!$row)json_response(['error'=>'No quality report for this task'],404);
  $row['warnings']=json_decode($row['warnings_json'],true);unset($row['warnings_json']);
  json_response(['review'=>$row]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
 if(!$id||$id<1)json_response(['error'=>'Invalid task ID'],422);
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare('SELECT agent,status,result_json FROM orchestrator_tasks WHERE id=? FOR UPDATE');
 $stmt->execute([$id]);$task=$stmt->fetch();
 if(!$task||!in_array($task['agent'],['script','seo'],true)||$task['status']!=='awaiting_review')
  { $pdo->rollBack();json_response(['error'=>'Completed script or SEO task required'],409); }
 $result=json_decode($task['result_json']??'',true);
 $draft=$result['draft']??null;
 if(!is_string($draft)){ $pdo->rollBack();json_response(['error'=>'Task has no draft text'],422); }
 $report=quality_check($task['agent'],$draft);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_quality_reviews(task_id,status,score,warnings_json) VALUES(?,'needs_review',?,?) ON DUPLICATE KEY UPDATE score=IF(status='needs_review',VALUES(score),score),warnings_json=IF(status='needs_review',VALUES(warnings_json),warnings_json)");
 $stmt->execute([$id,$report['score'],json_encode($report['warnings'],JSON_THROW_ON_ERROR)]);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'quality_checked','Heuristic quality scan completed; human review required')");
 $stmt->execute([$id]);$pdo->commit();
 json_response(['task_id'=>$id,'report'=>$report,'publishing_enabled'=>false]);
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
