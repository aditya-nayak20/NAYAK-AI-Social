<?php
declare(strict_types=1);
/**
 * CLI-only background runner for Planner, Script and SEO.
 * Reuses the authenticated localhost API, preserving its review gate.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit(1); }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/worker_heartbeat.php';
$token=app_config('APP_WRITE_TOKEN');
if(strlen($token)<24) {fwrite(STDERR,"APP_WRITE_TOKEN is not configured.\n");exit(1);}
if(!extension_loaded('curl')) {fwrite(STDERR,"PHP cURL extension is required.\n");exit(1);}
$lock=fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.'nayak_ai_social_agent_worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){fwrite(STDERR,"Worker already running; skipping.\n");exit(0);}
$url='http://127.0.0.1/NAYAK_AI_Social/backend/php/api/orchestrator/run_once.php';
$completed=0;
worker_heartbeat('agent','running','Worker pass started');
try{
 for($i=0;$i<3;$i++){
  $ch=curl_init($url);
  curl_setopt_array($ch,[
   CURLOPT_POST=>true,
   CURLOPT_POSTFIELDS=>'{}',
   CURLOPT_RETURNTRANSFER=>true,
   CURLOPT_CONNECTTIMEOUT=>5,
   CURLOPT_TIMEOUT=>150,
   CURLOPT_FOLLOWLOCATION=>false,
   CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.$token],
  ]);
  $raw=curl_exec($ch);
  $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
  $error=curl_error($ch);
  curl_close($ch);
  if($raw===false||$code!==200){
   throw new RuntimeException('Local orchestrator API failed: HTTP '.$code.($error?' (connection error)':''));
  }
  if(strlen($raw)>65536)throw new RuntimeException('Unexpected oversized API response');
  $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
  if(($data['status']??'')==='idle')break;
  if(($data['status']??'')!=='awaiting_review')throw new RuntimeException('Unexpected agent status');
  $completed++;
  $id=(int)($data['task_id']??0);
  $agent=(string)($data['agent']??'unknown');
  echo "Completed $agent task #$id; awaiting review.\n";
 }
 worker_heartbeat('agent',$completed>0?'completed':'idle','Processed '. $completed .' tasks');
 echo "Agent worker finished: $completed tasks. No media rendering or publishing.\n";
}catch(Throwable $e){
 worker_heartbeat('agent','failed','Worker failed; inspect local logs');
 error_log('[NAYAK agent worker] '.$e->getMessage());
 fwrite(STDERR,"Worker error. Check PHP/Apache logs; inspect running tasks before retry.\n");
 exit(1);
}finally{
 flock($lock,LOCK_UN);fclose($lock);
}
