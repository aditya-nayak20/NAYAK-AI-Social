<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();
 $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
 if(isset($_GET['channel_id'])&&(!$channel||$channel<1))json_response(['error'=>'Invalid channel_id'],422);
 $params=[];$where='';
 if($channel){$where=' WHERE c.id=?';$params[]=$channel;}
 $q=$pdo->prepare("SELECT c.id AS channel_id,c.name AS channel_name,c.platform,COALESCE(pc.paused,0) AS paused,COUNT(DISTINCT r.idea_id) AS pipelines,COUNT(DISTINCT t.id) AS tasks,COUNT(DISTINCT CASE WHEN t.status='queued' THEN t.id END) AS queued,COUNT(DISTINCT CASE WHEN t.status='running' THEN t.id END) AS running,COUNT(DISTINCT CASE WHEN t.status='awaiting_review' THEN t.id END) AS awaiting_review,COUNT(DISTINCT CASE WHEN t.status='failed' THEN t.id END) AS failed FROM channels c LEFT JOIN channel_production_controls pc ON pc.channel_id=c.id LEFT JOIN channel_strategy_pipeline_runs r ON r.project_id IN (SELECT id FROM projects WHERE channel_id=c.id) LEFT JOIN orchestrator_tasks t ON t.project_id=r.project_id".$where." GROUP BY c.id,c.name,c.platform,pc.paused ORDER BY c.id");
 $q->execute($params);$summary=$q->fetchAll();
 $params=[];$where='';
 if($channel){$where=' WHERE c.id=?';$params[]=$channel;}
 $q=$pdo->prepare("SELECT r.idea_id,r.project_id,r.planner_task_id,r.started_at,c.id AS channel_id,c.name AS channel_name,p.title AS project_title,t.id AS task_id,t.agent,t.status,t.attempts,t.max_attempts,t.updated_at,qr.status AS quality_status,qr.score AS quality_score FROM channel_strategy_pipeline_runs r JOIN projects p ON p.id=r.project_id JOIN channels c ON c.id=p.channel_id LEFT JOIN orchestrator_tasks t ON t.project_id=r.project_id LEFT JOIN orchestrator_quality_reviews qr ON qr.task_id=t.id".$where." ORDER BY r.started_at DESC,r.idea_id DESC,t.id ASC LIMIT 300");
 $q->execute($params);$rows=$q->fetchAll();
 $pipelines=[];
 foreach($rows as $r){
  $key=(string)$r['idea_id'];
  if(!isset($pipelines[$key]))$pipelines[$key]=['idea_id'=>(int)$r['idea_id'],'project_id'=>(int)$r['project_id'],'project_title'=>$r['project_title'],'channel_id'=>(int)$r['channel_id'],'channel_name'=>$r['channel_name'],'started_at'=>$r['started_at'],'tasks'=>[]];
  if($r['task_id']!==null)$pipelines[$key]['tasks'][]=['task_id'=>(int)$r['task_id'],'agent'=>$r['agent'],'status'=>$r['status'],'attempts'=>(int)$r['attempts'],'max_attempts'=>(int)$r['max_attempts'],'quality_status'=>$r['quality_status'],'quality_score'=>$r['quality_score']===null?null:(int)$r['quality_score'],'updated_at'=>$r['updated_at']];
 }
 json_response(['channels'=>$summary,'pipelines'=>array_values($pipelines),'read_only'=>true,'automatic_publishing'=>false,'note'=>'Task status is a snapshot. Awaiting review is not final approval.']);
}catch(Throwable $e){server_error($e);}
