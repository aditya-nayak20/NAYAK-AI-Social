<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();
try {
 $pdo=db();$pdo->beginTransaction();
 $row=$pdo->query("SELECT m.* FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id WHERE m.status='approved' AND COALESCE(pc.paused,0)=0 ORDER BY m.id ASC LIMIT 1 FOR UPDATE")->fetch();
 if(!$row){$pdo->commit();json_response(['status'=>'idle']);}
 $id=(int)$row['id'];
 $stmt=$pdo->prepare("UPDATE orchestrator_media_jobs SET status='running' WHERE id=? AND status='approved'");$stmt->execute([$id]);$pdo->commit();
 try {
  $base=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
  if(!in_array($base,['http://127.0.0.1:8018','http://localhost:8018'],true))throw new RuntimeException('Invalid local AI URL');
  $token=app_config('APP_WRITE_TOKEN');if(strlen($token)<24)throw new RuntimeException('Missing local token');
  $payload=json_encode(['narration'=>$row['narration'],'images'=>json_decode($row['images_json'],true,512,JSON_THROW_ON_ERROR),'captions'=>json_decode($row['captions_json'],true,512,JSON_THROW_ON_ERROR),'format'=>$row['format_type'],'language'=>$row['voice_language'],'scene_seconds'=>(int)$row['scene_seconds'],'reviewed'=>true],JSON_THROW_ON_ERROR);
  $ch=curl_init($base.'/api/agents/media/render');
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>900,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token]]);
  $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
  if(!is_string($raw)||$status!==200||strlen($raw)>65536)throw new RuntimeException('Local rendering failed');
  $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
  $filename=$data['result']['video']['filename']??null;
  if(!is_string($filename)||!preg_match('/^render_[a-f0-9]{20}\.mp4$/D',$filename))throw new RuntimeException('Invalid render output');
  $stmt=$pdo->prepare("UPDATE orchestrator_media_jobs SET status='rendered',output_filename=?,error_message=NULL WHERE id=? AND status='running'");
  $stmt->execute([$filename,$id]);
  json_response(['job_id'=>$id,'status'=>'rendered','filename'=>$filename,'publishing_enabled'=>false]);
 } catch(Throwable $e){
  error_log('[NAYAK media] '.$e->getMessage());
  $stmt=$pdo->prepare("UPDATE orchestrator_media_jobs SET status='failed',error_message='Render failed; check local logs' WHERE id=? AND status='running'");$stmt->execute([$id]);
  json_response(['job_id'=>$id,'status'=>'failed'],503);
 }
} catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
