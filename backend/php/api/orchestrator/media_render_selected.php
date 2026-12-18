<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();
$d=request_json();$id=filter_var($d['media_job_id']??null,FILTER_VALIDATE_INT);
if(!$id||$id<1||($d['confirmation']??'')!=='RENDER_SELECTED_MEDIA')json_response(['error'=>'Explicit media job confirmation required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT m.* FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id WHERE m.id=? AND m.status='approved' AND COALESCE(pc.paused,0)=0 FOR UPDATE");
 $q->execute([$id]);$job=$q->fetch();
 if(!$job){$pdo->rollBack();json_response(['error'=>'Selected media job is not approved or channel is paused'],409);}
 $q=$pdo->prepare("UPDATE orchestrator_media_jobs SET status='running' WHERE id=? AND status='approved'");$q->execute([$id]);$pdo->commit();
 try{
  $base=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
  if(!in_array($base,['http://127.0.0.1:8018','http://localhost:8018'],true))throw new RuntimeException('Invalid local AI URL');
  $token=app_config('APP_WRITE_TOKEN');if(strlen($token)<24)throw new RuntimeException('Local token not configured');
  $payload=json_encode(['narration'=>$job['narration'],'images'=>json_decode($job['images_json'],true,512,JSON_THROW_ON_ERROR),'captions'=>json_decode($job['captions_json'],true,512,JSON_THROW_ON_ERROR),'format'=>$job['format_type'],'language'=>$job['voice_language'],'scene_seconds'=>(int)$job['scene_seconds'],'reviewed'=>true],JSON_THROW_ON_ERROR);
  $ch=curl_init($base.'/api/agents/media/render');
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>900,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token]]);
  $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
  if(!is_string($raw)||$http!==200||strlen($raw)>65536)throw new RuntimeException('Local render failed');
  $result=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
  $filename=$result['result']['video']['filename']??null;
  if(!is_string($filename)||!preg_match('/^render_[a-f0-9]{20}\.mp4$/D',$filename))throw new RuntimeException('Invalid render filename');
  $q=$pdo->prepare("UPDATE orchestrator_media_jobs SET status='rendered',output_filename=?,error_message=NULL WHERE id=? AND status='running'");
  $q->execute([$filename,$id]);if($q->rowCount()!==1)throw new RuntimeException('Render state changed');
  json_response(['media_job_id'=>$id,'status'=>'rendered','output_filename'=>$filename,'requires_final_review'=>true,'publishing_enabled'=>false]);
 }catch(Throwable $e){
  error_log('[NAYAK selected render] '.$e->getMessage());
  $q=$pdo->prepare("UPDATE orchestrator_media_jobs SET status='failed',error_message='Render failed; inspect local logs' WHERE id=? AND status='running'");$q->execute([$id]);
  json_response(['media_job_id'=>$id,'status'=>'failed','error'=>'Render failed; inspect local logs'],503);
 }
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
