<?php
declare(strict_types=1);
/** Phase 105: project-scoped, single-use human script quality decision. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_local_request();require_write_token();
$d=request_json();
$taskId=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
$projectId=filter_var($d['project_id']??null,FILTER_VALIDATE_INT);
$decision=$d['decision']??null;
$notes=trim((string)($d['notes']??''));
if(!$taskId||$taskId<1||!$projectId||$projectId<1||!in_array($decision,['approved','rejected'],true)||($d['confirmation']??'')!=='REVIEW_SCRIPT_QUALITY'||mb_strlen($notes)>1000||($decision==='rejected'&&mb_strlen($notes)<10))json_response(['error'=>'Valid project, script task, decision, confirmation and rejection notes (10-1000 chars) required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT t.id,t.status,qr.status AS quality_status FROM orchestrator_tasks t JOIN orchestrator_quality_reviews qr ON qr.task_id=t.id WHERE t.id=? AND t.project_id=? AND t.agent='script' FOR UPDATE");
 $q->execute([$taskId,$projectId]);$row=$q->fetch(PDO::FETCH_ASSOC);
 if(!$row||$row['status']!=='awaiting_review'||$row['quality_status']!=='needs_review'){$pdo->rollBack();json_response(['error'=>'Script is not pending quality review for this project'],409);}
 $q=$pdo->prepare("UPDATE orchestrator_quality_reviews SET status=?,reviewed_at=UTC_TIMESTAMP() WHERE task_id=? AND status='needs_review'");
 $q->execute([$decision,$taskId]);
 if($q->rowCount()!==1){$pdo->rollBack();json_response(['error'=>'Review was already decided'],409);}
 $detail=json_encode(['source'=>'script_review_center','decision'=>$decision,'notes'=>$notes],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 $q=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,?,?)");
 $q->execute([$taskId,'quality_'.$decision,$detail]);
 $pdo->commit();
 json_response(['task_id'=>$taskId,'project_id'=>$projectId,'decision'=>$decision,'audit_event_recorded'=>true,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
