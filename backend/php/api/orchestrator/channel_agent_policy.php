<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $q=$pdo->query("SELECT c.id AS channel_id,c.name,COALESCE(pol.priority,'normal') AS priority,COALESCE(pol.max_running,1) AS max_running,COALESCE(pol.max_queued,100) AS max_queued,COALESCE(SUM(CASE WHEN t.status='queued' THEN 1 ELSE 0 END),0) AS queued,COALESCE(SUM(CASE WHEN t.status='running' THEN 1 ELSE 0 END),0) AS running FROM channels c LEFT JOIN channel_agent_queue_policies pol ON pol.channel_id=c.id LEFT JOIN projects p ON p.channel_id=c.id LEFT JOIN orchestrator_tasks t ON t.project_id=p.id GROUP BY c.id,c.name,pol.priority,pol.max_running,pol.max_queued ORDER BY c.id");
  $rows=[];
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){$r['channel_id']=(int)$r['channel_id'];foreach(['max_running','max_queued','queued','running'] as $k)$r[$k]=(int)$r[$k];$r['queue_over_limit']=$r['queued']>=$r['max_queued'];$rows[]=$r;}
  json_response(['policies'=>$rows,'read_only'=>true,'note'=>'max_queued is enforced by Phase 83 for known orchestrator queue writers; direct database writes bypass the application gate. Priority is strict across tiers, round-robin within each tier.']);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['channel_id']??null,FILTER_VALIDATE_INT);
 $priority=$d['priority']??null;$running=filter_var($d['max_running']??null,FILTER_VALIDATE_INT);$queued=filter_var($d['max_queued']??null,FILTER_VALIDATE_INT);
 if(!$id||$id<1||!in_array($priority,['high','normal','low'],true)||$running===false||$running<1||$running>5||$queued===false||$queued<1||$queued>1000||($d['confirmation']??'')!=='SAVE_CHANNEL_AGENT_POLICY')json_response(['error'=>'Valid policy and explicit confirmation required'],422);
 $q=$pdo->prepare('SELECT id FROM channels WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn())json_response(['error'=>'Channel not found'],404);
 $q=$pdo->prepare('INSERT INTO channel_agent_queue_policies(channel_id,priority,max_running,max_queued) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE priority=VALUES(priority),max_running=VALUES(max_running),max_queued=VALUES(max_queued)');
 $q->execute([$id,$priority,$running,$queued]);
 json_response(['channel_id'=>(int)$id,'saved'=>true,'priority'=>$priority,'max_running'=>$running,'max_queued'=>$queued,'max_queued_enforced'=>true,'publishing_enabled'=>false]);
}catch(Throwable $e){server_error($e);}
