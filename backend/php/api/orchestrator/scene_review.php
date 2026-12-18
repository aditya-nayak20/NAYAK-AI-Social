<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['scene_id']??null,FILTER_VALIDATE_INT);
$decision=$d['decision']??null;
$prompt=trim((string)($d['image_prompt']??''));
if(!$id||$id<1||!in_array($decision,['approved','rejected'],true)||mb_strlen($prompt)<10||mb_strlen($prompt)>600||($d['confirmation']??'')!=='REVIEW_SCENE')json_response(['error'=>'Valid prompt and explicit scene decision required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare("UPDATE orchestrator_script_scenes SET status=?,image_prompt=? WHERE id=? AND status='pending_review'");
 $stmt->execute([$decision,$prompt,$id]);
 if($stmt->rowCount()!==1){$pdo->rollBack();json_response(['error'=>'Scene not pending review'],409);}
 $audit=$pdo->prepare('INSERT INTO orchestrator_visual_review_audit(review_kind,scene_id,decision) VALUES(?,?,?)');
 $audit->execute(['scene',$id,$decision]);
 $pdo->commit();
 json_response(['scene_id'=>$id,'status'=>$decision,'image_generation_enabled'=>false,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
