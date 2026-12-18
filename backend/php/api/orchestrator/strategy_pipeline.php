<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  if(!$channel||$channel<1)json_response(['error'=>'Valid channel_id required'],422);
  $q=$pdo->prepare("SELECT r.idea_id,r.project_id,r.planner_task_id,r.started_at,t.status AS planner_status FROM channel_strategy_pipeline_runs r JOIN channel_strategy_ideas i ON i.id=r.idea_id JOIN orchestrator_tasks t ON t.id=r.planner_task_id WHERE i.channel_id=? ORDER BY r.started_at DESC LIMIT 100");
  $q->execute([$channel]);json_response(['runs'=>$q->fetchAll(),'automatic_publishing'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $idea=filter_var($d['idea_id']??null,FILTER_VALIDATE_INT);
 if(!$idea||$idea<1||($d['confirmation']??'')!=='START_APPROVED_IDEA_PIPELINE')json_response(['error'=>'Explicit approved idea confirmation required'],422);
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT i.id,i.title,i.channel_id,i.project_id,p.title AS project_title,p.status AS project_status,COALESCE(pc.paused,0) AS paused,cp.video_format FROM channel_strategy_ideas i JOIN channel_strategy_drafts s ON s.id=i.strategy_id AND s.status='approved' JOIN projects p ON p.id=i.project_id AND p.channel_id=i.channel_id LEFT JOIN channel_production_controls pc ON pc.channel_id=i.channel_id LEFT JOIN channel_ai_profiles cp ON cp.channel_id=i.channel_id WHERE i.id=? AND i.status='converted' FOR UPDATE");
 $q->execute([$idea]);$row=$q->fetch();
 if(!$row||!$row['project_id']||$row['project_status']!=='draft'||(int)$row['paused']===1){$pdo->rollBack();json_response(['error'=>'Converted draft project with unpaused channel required'],409);}
 $q=$pdo->prepare('SELECT idea_id FROM channel_strategy_pipeline_runs WHERE idea_id=?');$q->execute([$idea]);
 if($q->fetch()){$pdo->rollBack();json_response(['error'=>'Pipeline already started for this idea'],409);}
 $q=$pdo->prepare('SELECT COUNT(*) FROM orchestrator_tasks WHERE project_id=?');$q->execute([$row['project_id']]);
 if((int)$q->fetchColumn()>0){$pdo->rollBack();json_response(['error'=>'Project already has orchestrator tasks'],409);}
 $format=in_array($row['video_format'],['shorts','long'],true)?$row['video_format']:'shorts';
 $topic=mb_substr(trim((string)$row['title']),0,300);
 assert_channel_queue_capacity($pdo,(int)$row['project_id']);
 $q=$pdo->prepare("INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,'planner',?,?)");
 $q->execute([$row['project_id'],$topic,$format]);$task=(int)$pdo->lastInsertId();
 $q=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'created','Manually started from approved strategy idea')");
 $q->execute([$task]);
 $q=$pdo->prepare('INSERT INTO channel_strategy_pipeline_runs(idea_id,project_id,planner_task_id) VALUES(?,?,?)');
 $q->execute([$idea,$row['project_id'],$task]);$pdo->commit();
 json_response(['idea_id'=>$idea,'project_id'=>(int)$row['project_id'],'planner_task_id'=>$task,'status'=>'queued','format'=>$format,'publishing_enabled'=>false],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();if($e instanceof DomainException && $e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Channel queue is at capacity; retry after queued tasks complete','code'=>'CHANNEL_QUEUE_CAPACITY_REACHED'],409);server_error($e);}
