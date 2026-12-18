<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
try {
 if ($_SERVER['REQUEST_METHOD']==='GET') {
    require_local_request();
    $rows=db()->query('SELECT t.id,t.project_id,p.title AS project_title,t.agent,t.topic,t.format_type,t.status,t.attempts,t.max_attempts,t.created_at,t.updated_at FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id ORDER BY t.id DESC LIMIT 100')->fetchAll();
    json_response(['tasks'=>$rows,'automatic_publishing'=>false]);
 }
 require_method('POST');require_write_token();
 $data=request_json();
 $project=filter_var($data['project_id']??null,FILTER_VALIDATE_INT);
 $topic=trim((string)($data['topic']??''));
 $format=(string)($data['format']??'shorts');
 if (!$project||$project<1||$topic===''||mb_strlen($topic)>300||!in_array($format,['shorts','long'],true))
    json_response(['error'=>'Invalid project, topic or format'],422);
 $stmt=db()->prepare('SELECT id FROM projects WHERE id=?');$stmt->execute([$project]);
 if (!$stmt->fetch()) json_response(['error'=>'Project not found'],404);
 $pdo=db();$pdo->beginTransaction();
 assert_channel_queue_capacity($pdo,(int)$project);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,'planner',?,?)");
 $stmt->execute([$project,$topic,$format]);$id=(int)$pdo->lastInsertId();
 $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'created','Queued for review-first planning')");
 $event->execute([$id]);$pdo->commit();
 json_response(['task_id'=>$id,'status'=>'queued','agent'=>'planner'],201);
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
