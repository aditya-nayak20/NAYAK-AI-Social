<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
$decision=$d['decision']??null;
if(!$id||$id<1||!in_array($decision,['approved','rejected'],true)||($d['confirmation']??'')!=='REVIEW_QUALITY')json_response(['error'=>'Explicit review decision required'],422);
try {
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare("UPDATE orchestrator_quality_reviews SET status=?,reviewed_at=UTC_TIMESTAMP() WHERE task_id=? AND status='needs_review'");
 $stmt->execute([$decision,$id]);
 if($stmt->rowCount()!==1){$pdo->rollBack();json_response(['error'=>'No pending quality review'],409);}
 $stmt=$pdo->prepare('INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,?,?)');
 $stmt->execute([$id,'quality_'.$decision,'Human quality review decision recorded']);
 $pdo->commit();json_response(['task_id'=>$id,'decision'=>$decision,'publishing_enabled'=>false]);
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
