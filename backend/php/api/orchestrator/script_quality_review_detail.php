<?php
declare(strict_types=1);
/** Phase 104: project-scoped, read-only script draft and heuristic quality report. */
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
$taskId=filter_var($_GET['task_id']??null,FILTER_VALIDATE_INT);
$projectId=filter_var($_GET['project_id']??null,FILTER_VALIDATE_INT);
if(!$taskId||$taskId<1||!$projectId||$projectId<1)json_response(['error'=>'Valid task_id and project_id required'],422);
try{
 $q=db()->prepare("SELECT t.id,t.project_id,t.agent,t.status,t.result_json,qr.status AS quality_status,qr.score,qr.warnings_json,qr.checked_at,qr.reviewed_at FROM orchestrator_tasks t LEFT JOIN orchestrator_quality_reviews qr ON qr.task_id=t.id WHERE t.id=? AND t.project_id=? AND t.agent='script' LIMIT 1");
 $q->execute([$taskId,$projectId]);$row=$q->fetch(PDO::FETCH_ASSOC);
 if(!$row)json_response(['error'=>'Script task not found for project'],404);
 $result=json_decode((string)($row['result_json']??''),true);
 $draft=is_array($result)&&is_string($result['draft']??null)?$result['draft']:null;
 $warnings=json_decode((string)($row['warnings_json']??''),true);
 json_response(['task_id'=>(int)$row['id'],'project_id'=>(int)$row['project_id'],'task_status'=>$row['status'],'draft'=>$draft,'quality'=>['status'=>$row['quality_status'],'score'=>$row['score']===null?null:(int)$row['score'],'warnings'=>is_array($warnings)?$warnings:[],'checked_at'=>$row['checked_at'],'reviewed_at'=>$row['reviewed_at']],'read_only'=>true,'approval_performed'=>false,'publishing_enabled'=>false,'note'=>'Quality score is heuristic. Inspect originality, factual accuracy and platform rules before any approval.']);
}catch(Throwable $e){server_error($e);}
