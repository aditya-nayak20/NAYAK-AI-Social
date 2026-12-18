<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit(1);}
require_once __DIR__.'/../config/database.php';
if(!extension_loaded('curl')){fwrite(STDERR,"PHP cURL required\n");exit(1);}
$token=app_config('APP_WRITE_TOKEN');
if(strlen($token)<24){fwrite(STDERR,"APP_WRITE_TOKEN missing\n");exit(1);}
$lock=fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.'nayak_scene_image_worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Worker already active\n";exit(0);}
$sceneId=0;
try{
 $hb=db()->prepare("INSERT INTO production_worker_heartbeats(worker_name,last_started_at,last_status,detail) VALUES('scene_image',NOW(),'running','Worker pass started') ON DUPLICATE KEY UPDATE last_started_at=NOW(),last_status='running',detail='Worker pass started'");
 $hb->execute();
 $pdo=db();$pdo->beginTransaction();
 $row=$pdo->query("SELECT q.scene_id,s.image_prompt,t.format_type FROM orchestrator_scene_image_queue q JOIN orchestrator_script_scenes s ON s.id=q.scene_id JOIN orchestrator_tasks t ON t.id=s.script_task_id JOIN orchestrator_quality_reviews r ON r.task_id=t.id JOIN projects p ON p.id=t.project_id LEFT JOIN channel_production_controls pc ON pc.channel_id=p.channel_id WHERE q.status='queued' AND COALESCE(pc.paused,0)=0 AND s.status='approved' AND r.status='approved' ORDER BY q.created_at,q.scene_id LIMIT 1 FOR UPDATE")->fetch();
 if(!$row){$pdo->commit();$hb=db()->prepare("UPDATE production_worker_heartbeats SET last_finished_at=NOW(),last_status='idle',detail='No eligible queued scene' WHERE worker_name='scene_image'");$hb->execute();echo "No approved scenes queued\n";exit(0);}
 $sceneId=(int)$row['scene_id'];
 $q=$pdo->prepare("UPDATE orchestrator_scene_image_queue SET status='running',attempts=attempts+1 WHERE scene_id=? AND status='queued'");$q->execute([$sceneId]);
 $q=$pdo->prepare("INSERT INTO orchestrator_scene_images(scene_id,status) VALUES(?,'generating')");$q->execute([$sceneId]);
 $pdo->commit();
 $base=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
 if(!in_array($base,['http://127.0.0.1:8018','http://localhost:8018'],true))throw new RuntimeException('Local AI URL invalid');
 $payload=json_encode(['prompt'=>$row['image_prompt'],'aspect'=>$row['format_type'],'seed'=>$sceneId%2147483647,'reviewed'=>true],JSON_THROW_ON_ERROR);
 $ch=curl_init($base.'/api/agents/images/generate');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>600,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token]]);
 $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($raw)||$code!==200||strlen($raw)>16384)throw new RuntimeException('Local image model unavailable');
 $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);$filename=$data['filename']??null;
 if(!is_string($filename)||!preg_match('/^ai_[a-f0-9]{24}\.png$/D',$filename))throw new RuntimeException('Invalid output filename');
 $pdo->beginTransaction();
 $q=$pdo->prepare("UPDATE orchestrator_scene_images SET status='generated',filename=? WHERE scene_id=? AND status='generating'");$q->execute([$filename,$sceneId]);
 if($q->rowCount()!==1)throw new RuntimeException('Scene image reservation changed');
 $q=$pdo->prepare("UPDATE orchestrator_scene_image_queue SET status='completed',error_message=NULL WHERE scene_id=? AND status='running'");$q->execute([$sceneId]);
 $pdo->commit();
 $hb=$pdo->prepare("UPDATE production_worker_heartbeats SET last_finished_at=NOW(),last_status='completed',detail=? WHERE worker_name='scene_image'");
 $hb->execute(['Generated scene #'.$sceneId]);
 echo "Generated scene #$sceneId; human image approval required.\n";
}catch(Throwable $e){
 if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
 error_log('[NAYAK scene worker] '.$e->getMessage());
 if($sceneId>0&&isset($pdo)){
  try{$pdo->beginTransaction();$q=$pdo->prepare("UPDATE orchestrator_scene_image_queue SET status='failed',error_message='Generation failed; inspect local logs' WHERE scene_id=? AND status='running'");$q->execute([$sceneId]);
   $q=$pdo->prepare("DELETE FROM orchestrator_scene_images WHERE scene_id=? AND status='generating'");$q->execute([$sceneId]);$pdo->commit();}catch(Throwable $ignored){if($pdo->inTransaction())$pdo->rollBack();}
 }
 try{$hb=db()->prepare("UPDATE production_worker_heartbeats SET last_finished_at=NOW(),last_status='failed',detail='Inspect PHP logs' WHERE worker_name='scene_image'");$hb->execute();}catch(Throwable $ignored){}
 fwrite(STDERR,"Scene image worker failed; inspect logs.\n");exit(1);
}finally{flock($lock,LOCK_UN);fclose($lock);}
