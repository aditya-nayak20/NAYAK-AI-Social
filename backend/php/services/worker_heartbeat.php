<?php
declare(strict_types=1);
/** Best-effort CLI worker health telemetry; never interrupt production work for monitoring. */
require_once __DIR__.'/../config/database.php';
function worker_heartbeat(string $name,string $status,string $detail=''): void {
 if(!in_array($name,['agent','schedule'],true)||!in_array($status,['running','completed','idle','failed'],true))return;
 try{
  $pdo=db();
  $message=mb_substr($detail,0,180);
  if($status==='running'){
   $q=$pdo->prepare("INSERT INTO production_worker_heartbeats(worker_name,last_started_at,last_status,detail) VALUES(?,NOW(),?,?) ON DUPLICATE KEY UPDATE last_started_at=NOW(),last_finished_at=NULL,last_status=VALUES(last_status),detail=VALUES(detail)");
  }else{
   $q=$pdo->prepare("INSERT INTO production_worker_heartbeats(worker_name,last_started_at,last_finished_at,last_status,detail) VALUES(?,NOW(),NOW(),?,?) ON DUPLICATE KEY UPDATE last_finished_at=NOW(),last_status=VALUES(last_status),detail=VALUES(detail)");
  }
  $q->execute([$name,$status,$message]);
 }catch(Throwable $e){error_log('[NAYAK heartbeat] '.$name.': '.$e->getMessage());}
}
