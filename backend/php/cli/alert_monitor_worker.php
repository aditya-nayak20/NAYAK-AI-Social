<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit(1);}
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../services/system_alert_evaluator.php';
$lockPath=sys_get_temp_dir().'/nayak_social_alert_monitor.lock';
$lock=fopen($lockPath,'c');
if($lock===false||!flock($lock,LOCK_EX|LOCK_NB)){fwrite(STDERR,"Alert monitor already running or lock unavailable\n");exit(2);}
try{
 $pdo=db();
 $alerts=evaluate_system_alerts($pdo);
 $pdo->beginTransaction();
 $upsert=$pdo->prepare("INSERT INTO system_alert_history(alert_key,alert_type,source_name,severity,message,suggested_action,status) VALUES(?,?,?,?,?,?,'open') ON DUPLICATE KEY UPDATE severity=VALUES(severity),message=VALUES(message),suggested_action=VALUES(suggested_action),last_seen_at=NOW(),status='open',resolved_at=NULL");
 $keys=[];
 foreach($alerts as $a){
  $key=hash('sha256',$a['type'].'|'.$a['source']);
  $keys[]=$key;
  $upsert->execute([$key,$a['type'],$a['source'],$a['level'],substr($a['message'],0,500),substr($a['action'],0,500)]);
 }
 if($keys){
  $placeholders=implode(',',array_fill(0,count($keys),'?'));
  $resolve=$pdo->prepare("UPDATE system_alert_history SET status='resolved',resolved_at=NOW() WHERE status='open' AND alert_key NOT IN ($placeholders)");
  $resolve->execute($keys);
 }else{$pdo->exec("UPDATE system_alert_history SET status='resolved',resolved_at=NOW() WHERE status='open'");}
 $pdo->commit();
 echo "Alert snapshot saved: ".count($alerts)." active alerts. No agent or publishing actions.\n";
}catch(Throwable $e){
 if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
 error_log('[NAYAK alert monitor] '.$e->getMessage());
 fwrite(STDERR,"Alert snapshot failed; inspect local PHP logs.\n");
 exit(1);
}finally{flock($lock,LOCK_UN);fclose($lock);}
