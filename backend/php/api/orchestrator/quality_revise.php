<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
$feedback=trim((string)($d['feedback']??''));
if(!$id||$id<1||$feedback===''||mb_strlen($feedback)>1000||($d['confirmation']??'')!=='REVISE_REJECTED')json_response(['error'=>'Rejected task, feedback and explicit confirmation required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare("SELECT t.id,t.project_id,t.agent,t.topic,t.format_type,q.status FROM orchestrator_tasks t JOIN orchestrator_quality_reviews q ON q.task_id=t.id WHERE t.id=? FOR UPDATE");
 $stmt->execute([$id]);$source=$stmt->fetch();
 if(!$source||$source['status']!=='rejected'||!in_array($source['agent'],['script','seo'],true)){$pdo->rollBack();json_response(['error'=>'Task must have a rejected quality review'],409);}
 $stmt=$pdo->prepare('SELECT id FROM orchestrator_quality_revisions WHERE source_task_id=?');$stmt->execute([$id]);
 if($stmt->fetch()){$pdo->rollBack();json_response(['error'=>'One revision per rejected task is allowed'],409);}
 assert_channel_queue_capacity($pdo,(int)$source['project_id']);
 $stmt=$pdo->prepare('INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,?,?,?)');
 $stmt->execute([(int)$source['project_id'],$source['agent'],$source['topic'],$source['format_type']]);
 $revision=(int)$pdo->lastInsertId();
 $stmt=$pdo->prepare('INSERT INTO orchestrator_quality_revisions(source_task_id,revision_task_id,feedback) VALUES(?,?,?)');
 $stmt->execute([$id,$revision,$feedback]);
 $stmt=$pdo->prepare('INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,?,?)');
 $stmt->execute([$id,'revision_requested','Human requested a new draft task #'.$revision]);
 $stmt->execute([$revision,'revision_queued','Revision of rejected task #'.$id]);
 $pdo->commit();json_response(['source_task_id'=>$id,'revision_task_id'=>$revision,'status'=>'queued','publishing_enabled'=>false],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
