<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/system_alert_evaluator.php';
require_local_request();
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $rows=$pdo->query('SELECT id,alert_key,alert_type,source_name,severity,message,suggested_action,status,first_seen_at,last_seen_at,resolved_at FROM system_alert_history ORDER BY last_seen_at DESC,id DESC LIMIT 150')->fetchAll();
  json_response(['history'=>$rows,'read_only'=>true,'note'=>'History updates only when an authenticated snapshot is explicitly requested.']);
 }
 require_method('POST');require_write_token();
 $data=request_json();$action=(string)($data['action']??'');
 if($action==='snapshot'){
  if(($data['confirmation']??'')!=='RECORD_ALERT_SNAPSHOT')json_response(['error'=>'Confirmation required'],422);
  $alerts=evaluate_system_alerts($pdo);
  $pdo->beginTransaction();
  $upsert=$pdo->prepare("INSERT INTO system_alert_history(alert_key,alert_type,source_name,severity,message,suggested_action,status) VALUES(?,?,?,?,?,?,'open') ON DUPLICATE KEY UPDATE severity=VALUES(severity),message=VALUES(message),suggested_action=VALUES(suggested_action),last_seen_at=NOW(),status='open',resolved_at=NULL");
  $keys=[];
  foreach($alerts as $a){
   $key=hash('sha256',$a['type'].'|'.$a['source']);
   $keys[]=$key;
   $upsert->execute([$key,$a['type'],$a['source'],$a['level'],mb_substr($a['message'],0,500),mb_substr($a['action'],0,500)]);
  }
  // Snapshot resolution only for previously recorded alerts absent from this successful evaluation.
  if($keys){
   $placeholders=implode(',',array_fill(0,count($keys),'?'));
   $resolve=$pdo->prepare("UPDATE system_alert_history SET status='resolved',resolved_at=NOW() WHERE status='open' AND alert_key NOT IN ($placeholders)");
   $resolve->execute($keys);
  }else{
   $pdo->exec("UPDATE system_alert_history SET status='resolved',resolved_at=NOW() WHERE status='open'");
  }
  $pdo->commit();
  json_response(['recorded'=>count($alerts),'snapshot_complete'=>true,'note'=>'Snapshot stored; absent alerts marked resolved. No tasks changed.']);
 }
 json_response(['error'=>'Unsupported action'],422);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
