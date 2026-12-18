<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['job_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='APPROVE_MEDIA')json_response(['error'=>'Explicit approval required'],422);
try {
 $stmt=db()->prepare("UPDATE orchestrator_media_jobs SET status='approved' WHERE id=? AND status='pending_review'");
 $stmt->execute([$id]);
 if(!$stmt->rowCount())json_response(['error'=>'Job not found or not pending review'],409);
 json_response(['job_id'=>$id,'status'=>'approved']);
} catch(Throwable $e){server_error($e);}
