<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/channel_queue_capacity.php';
require_method('POST');
require_write_token();

function plan_event(PDO $pdo,int $id,string $type,string $detail): void {
    $q=$pdo->prepare('INSERT INTO editorial_plan_events(plan_id,event_type,detail) VALUES(?,?,?)');
    $q->execute([$id,$type,$detail]);
}
function plan_lock(PDO $pdo,int $id): array {
    $q=$pdo->prepare('SELECT * FROM editorial_plans WHERE id=? FOR UPDATE');
    $q->execute([$id]); $row=$q->fetch();
    if(!$row){$pdo->rollBack();json_response(['error'=>'Plan missing'],404);}
    return $row;
}
function plan_conflict(PDO $pdo,string $message): never {
    $pdo->rollBack();json_response(['error'=>$message],409);
}
function get_brief(array $row): array {
    $url=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
    if(!in_array($url,['http://127.0.0.1:8018','http://localhost:8018'],true))throw new RuntimeException('AI service must be local');
    $ch=curl_init($url.'/api/editorial/brief');
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode([
        'topic'=>$row['topic'],'format'=>$row['format_type'],'language'=>$row['language']
    ],JSON_THROW_ON_ERROR),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>110,
    CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.app_config('APP_WRITE_TOKEN')]]);
    try{$raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);}
    finally{curl_close($ch);}
    if($status!==200||!is_string($raw)||strlen($raw)>100000)throw new RuntimeException('AI unavailable');
    $v=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($v)||($v['review_required']??null)!==true||($v['publishing_enabled']??null)!==false
       ||!is_string($v['draft']??null)||trim($v['draft'])===''||mb_strlen($v['draft'])>10000
       ||!is_string($v['model']??null)||strlen($v['model'])>150||!str_ends_with($v['model'],':free'))
        throw new RuntimeException('Invalid AI brief');
    return $v;
}
try {
    $d=request_json();$action=$d['action']??null;$pdo=db();
    if($action==='list'){
        $plans=$pdo->query("SELECT e.id,e.project_id,p.title AS project_title,e.topic,e.format_type,e.language,e.status,e.draft,e.model,e.attempts,e.planner_task_id,e.updated_at,IF(e.lease_until<=UTC_TIMESTAMP(),1,0) AS lease_expired FROM editorial_plans e JOIN projects p ON p.id=e.project_id ORDER BY e.id DESC LIMIT 100")->fetchAll();
        $projects=$pdo->query('SELECT id,title FROM projects ORDER BY id DESC LIMIT 100')->fetchAll();
        json_response(['plans'=>$plans,'projects'=>$projects,'publishing_enabled'=>false]);
    }
    if($action==='create'){
        $project=filter_var($d['project_id']??null,FILTER_VALIDATE_INT);
        $topic=$d['topic']??null;$format=$d['format']??null;$language=$d['language']??null;
        if(!$project||$project<1||!is_string($topic)||!mb_check_encoding($topic,'UTF-8')
           ||!in_array($format,['shorts','long'],true)||!in_array($language,['Hindi','English','Rajasthani'],true))
            json_response(['error'=>'Invalid editorial plan'],422);
        $topic=trim(preg_replace('/\s+/u',' ',$topic));
        if($topic===''||mb_strlen($topic)>150)json_response(['error'=>'Topic must be 1–150 characters'],422);
        $hash=hash('sha256',mb_strtolower($topic,'UTF-8'));
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT id FROM projects WHERE id=? FOR UPDATE');$q->execute([$project]);
        if(!$q->fetchColumn())plan_conflict($pdo,'Project missing');
        $q=$pdo->prepare('SELECT id FROM editorial_plans WHERE project_id=? AND topic_hash=? AND format_type=? AND language=?');
        $q->execute([$project,$hash,$format,$language]);$existing=$q->fetchColumn();
        if($existing){$pdo->commit();json_response(['id'=>(int)$existing,'existing'=>true]);}
        $q=$pdo->prepare('INSERT INTO editorial_plans(project_id,topic,topic_hash,format_type,language) VALUES(?,?,?,?,?)');
        $q->execute([$project,$topic,$hash,$format,$language]);$id=(int)$pdo->lastInsertId();
        plan_event($pdo,$id,'created','Original user-selected topic reserved');
        $pdo->commit();json_response(['id'=>$id,'existing'=>false],201);
    }
    $id=filter_var($d['id']??null,FILTER_VALIDATE_INT);
    if(!$id||$id<1)json_response(['error'=>'Valid plan ID required'],422);
    if($action==='history'){
        $q=$pdo->prepare('SELECT event_type,detail,created_at FROM editorial_plan_events WHERE plan_id=? ORDER BY id ASC LIMIT 100');
        $q->execute([$id]);json_response(['events'=>$q->fetchAll()]);
    }
    if($action==='generate'&&($d['confirmation']??null)==='GENERATE_EDITORIAL'){
        $pdo->beginTransaction();$row=plan_lock($pdo,$id);
        $q=$pdo->prepare("UPDATE editorial_plans SET status='generating',attempts=attempts+1,generation_token=?,lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) WHERE id=? AND attempts<3 AND (status IN ('pending','failed') OR (status='generating' AND lease_until<=UTC_TIMESTAMP()))");
        $token=bin2hex(random_bytes(16));$q->execute([$token,$id]);
        if($q->rowCount()!==1)plan_conflict($pdo,'Not eligible for generation; review state, lease or attempt limit');
        plan_event($pdo,$id,'generation_claimed','Attempt '.((int)$row['attempts']+1));
        $pdo->commit();
        try{$brief=get_brief($row);}catch(Throwable $e){$brief=null;}
        $pdo->beginTransaction();
        $q=$pdo->prepare("UPDATE editorial_plans SET status=?,draft=?,model=?,generation_token=NULL,lease_until=NULL WHERE id=? AND status='generating' AND generation_token=? AND lease_until>UTC_TIMESTAMP()");
        $q->execute([$brief?'review':'failed',$brief['draft']??null,$brief['model']??null,$id,$token]);
        if($q->rowCount()!==1)plan_conflict($pdo,'Generation lease lost; previous result discarded');
        plan_event($pdo,$id,$brief?'review_required':'generation_failed',$brief?'AI brief saved; manual review required':'Provider failed; explicit retry only');
        $pdo->commit();json_response($brief?['status'=>'review']:['error'=>'Free AI unavailable; retry manually within limit','status'=>'failed'],$brief?200:502);
    }
    if($action==='review'&&($d['confirmation']??null)==='REVIEW_EDITORIAL'){
        $decision=$d['decision']??null;
        if(!in_array($decision,['approved','rejected'],true))json_response(['error'=>'Invalid decision'],422);
        $pdo->beginTransaction();
        // Queue admission lock ordering matches orchestrator creation.
        if($decision==='approved'&&$pdo->query('SELECT id FROM orchestrator_channel_dispatch_cursor WHERE id=1 FOR UPDATE')->fetchColumn()===false)
            throw new RuntimeException('Queue migration required');
        $row=plan_lock($pdo,$id);
        if($row['status']===$decision){$pdo->commit();json_response(['status'=>$decision,'planner_task_id'=>$row['planner_task_id'],'existing'=>true]);}
        if($row['status']!=='review'||!is_string($row['draft'])||trim($row['draft'])==='')plan_conflict($pdo,'Only generated plans awaiting review can be decided');
        $task=null;
        if($decision==='approved'){
            assert_channel_queue_capacity($pdo,(int)$row['project_id']);
            $q=$pdo->prepare("INSERT INTO orchestrator_tasks(project_id,agent,topic,format_type) VALUES(?,'planner',?,?)");
            $q->execute([$row['project_id'],$row['topic'],$row['format_type']]);$task=(int)$pdo->lastInsertId();
            $q=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'created',?)");
            $q->execute([$task,'Human-approved editorial plan #'.$id]);
        }
        $q=$pdo->prepare('UPDATE editorial_plans SET status=?,planner_task_id=? WHERE id=?');
        $q->execute([$decision,$task,$id]);
        plan_event($pdo,$id,$decision,$task?'Approved; planner task #'.$task:'Rejected; no queue action');
        $pdo->commit();json_response(['status'=>$decision,'planner_task_id'=>$task,'publishing_enabled'=>false]);
    }
    json_response(['error'=>'Invalid action or confirmation'],422);
}catch(Throwable $e){
    if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
    if($e instanceof DomainException&&$e->getMessage()==='CHANNEL_QUEUE_CAPACITY_REACHED')json_response(['error'=>'Queue at capacity; approval not recorded'],409);
    server_error($e);
}
