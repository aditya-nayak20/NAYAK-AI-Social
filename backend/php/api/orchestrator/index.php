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
 // A client-generated UUID identifies one logical request across HTTP retries.
 $key=(string)($data['idempotency_key']??'');
 if(!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',$key))
    json_response(['error'=>'Valid UUID idempotency_key required for Planner creation'],422);
 $key=strtolower($key);
 $hash=hash('sha256',json_encode(['project_id'=>(int)$project,'topic'=>$topic,'format'=>$format],JSON_THROW_ON_ERROR));
 $pdo=db();$pdo->beginTransaction();
 // Shared cursor serializes admission and receipt lookup against concurrent requests.
 $lock=$pdo->query('SELECT id FROM orchestrator_channel_dispatch_cursor WHERE id=1 FOR UPDATE')->fetchColumn();
 if($lock===false)throw new RuntimeException('Migration 023 required');
 $lookup=$pdo->prepare('SELECT task_id,request_hash FROM orchestrator_task_idempotency WHERE idempotency_key=?');
 $lookup->execute([$key]);$existing=$lookup->fetch();
 if($existing){
  if(!hash_equals((string)$existing['request_hash'],$hash)){
   $pdo->rollBack();json_response(['error'=>'Idempotency key already used for a different request','code'=>'IDEMPOTENCY_CONFLICT'],409);
  }
  $pdo->commit();
  json_response(['task_id'=>(int)$existing['task_id'],'status'=>'existing','agent'=>'planner','idempotent_replay'=>true],200);
 }
 assert_channel_queue_capacity($pdo,(int)$project);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,'planner',?,?)");
 $stmt->execute([$project,$topic,$format]);$id=(int)$pdo->lastInsertId();
 $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'created','Queued for review-first planning')");
 $event->execute([$id]);
 $receipt=$pdo->prepare('INSERT INTO orchestrator_task_idempotency(idempotency_key,request_hash,task_id) VALUES(?,?,?)');
 $receipt->execute([$key,$hash,$id]);
 $pdo->commit();
 json_response(['task_id'=>$id,'status'=>'queued','agent'=>'planner','idempotent_replay'=>false],201);
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
