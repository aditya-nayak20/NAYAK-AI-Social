<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{
 $pdo=db();$channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
 if(isset($_GET['channel_id'])&&(!$channel||$channel<1))json_response(['error'=>'Invalid channel_id'],422);
 $where=$channel?' AND p.channel_id=?':'';$params=$channel?[$channel]:[];
 $sql="SELECT t.id AS task_id,t.project_id,p.title AS project_title,p.channel_id,c.name AS channel_name,t.agent,t.status,t.attempts,t.max_attempts,t.updated_at,t.error_message,COALESCE(pc.paused,0) AS channel_paused FROM orchestrator_tasks t JOIN projects p ON p.id=t.project_id JOIN channels c ON c.id=p.channel_id LEFT JOIN channel_production_controls pc ON pc.channel_id=c.id WHERE t.status IN ('failed','running')".$where." ORDER BY t.updated_at DESC LIMIT 100";
 $q=$pdo->prepare($sql);$q->execute($params);$rows=$q->fetchAll();
 $out=[];$failed=0;$running=0;$stale=0;
 foreach($rows as $r){
  $isStale=$r['status']==='running'&&strtotime((string)$r['updated_at'])!==false&&strtotime((string)$r['updated_at'])<time()-1800;
  if($r['status']==='failed')$failed++;else $running++;
  if($isStale)$stale++;
  $out[]=['task_id'=>(int)$r['task_id'],'project_id'=>(int)$r['project_id'],'project_title'=>$r['project_title'],'channel_id'=>(int)$r['channel_id'],'channel_name'=>$r['channel_name'],'agent'=>$r['agent'],'status'=>$r['status'],'attempts'=>(int)$r['attempts'],'max_attempts'=>(int)$r['max_attempts'],'updated_at'=>$r['updated_at'],'error_message'=>$r['error_message'],'channel_paused'=>(bool)$r['channel_paused'],'possibly_stalled'=>$isStale,'manual_retry_eligible'=>$r['status']==='failed'&&(int)$r['attempts']<(int)$r['max_attempts']&&!(bool)$r['channel_paused']];
 }
 json_response(['tasks'=>$out,'summary'=>['failed'=>$failed,'running'=>$running,'possibly_stalled'=>$stale],'stale_threshold_minutes'=>30,'note'=>'Possibly stalled is diagnostic only. Do not retry running tasks without investigating worker process.','automatic_recovery'=>false]);
}catch(Throwable $e){server_error($e);}
