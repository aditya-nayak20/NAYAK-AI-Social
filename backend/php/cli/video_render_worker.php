<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit(1);}
require_once __DIR__.'/../config/database.php';
if(!extension_loaded('curl')){fwrite(STDERR,"PHP cURL required\n");exit(1);}
$token=app_config('APP_WRITE_TOKEN');
if(strlen($token)<24){fwrite(STDERR,"APP_WRITE_TOKEN missing\n");exit(1);}
$lock=fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.'nayak_video_render_worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){echo "Video worker already active\n";exit(0);}
try{
 $pdo=db();
 $q=$pdo->prepare("INSERT INTO production_worker_heartbeats(worker_name,last_started_at,last_status,detail) VALUES('video_render',NOW(),'running','Starting render pass') ON DUPLICATE KEY UPDATE last_started_at=NOW(),last_status='running',detail='Starting render pass'");
 $q->execute();
 $url='http://127.0.0.1/NAYAK_AI_Social/backend/php/api/orchestrator/media_run.php';
 $ch=curl_init($url);
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'{}',CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>960,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token]]);
 $raw=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($raw)||strlen($raw)>65536||$http!==200)throw new RuntimeException('Local media API returned HTTP '.$http);
 $result=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 $status=(string)($result['status']??'');
 if(!in_array($status,['idle','rendered'],true))throw new RuntimeException('Unexpected media result');
 $detail=$status==='rendered'?'Rendered media job #'.(int)($result['job_id']??0):'No approved media job';
 $q=$pdo->prepare("UPDATE production_worker_heartbeats SET last_finished_at=NOW(),last_status=?,detail=? WHERE worker_name='video_render'");
 $q->execute([$status==='idle'?'idle':'completed',$detail]);
 echo $detail."\n";
}catch(Throwable $e){
 error_log('[NAYAK video worker] '.$e->getMessage());
 try{$q=db()->prepare("UPDATE production_worker_heartbeats SET last_finished_at=NOW(),last_status='failed',detail='Inspect PHP and FastAPI logs' WHERE worker_name='video_render'");$q->execute();}catch(Throwable $ignored){}
 fwrite(STDERR,"Video render pass failed. Inspect local logs.\n");exit(1);
}finally{flock($lock,LOCK_UN);fclose($lock);}
