<?php
declare(strict_types=1);
/** Phase 116: manual-only action tracker; no automatic remediation. */
require_once __DIR__.'/../../config/bootstrap.php';
require_local_request();
$codes=['record_manual_snapshot','verify_migrations','inspect_integrity_findings','check_legacy_visual_events','compare_snapshots','review_flagged_stages','collect_comparable_history','continue_manual_review'];
$statuses=['open','in_progress','completed','dismissed'];
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $channel=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  $limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
  if($channel===false||$channel<1||$limit===false||$limit<1||$limit>200)json_response(['error'=>'Valid channel_id and limit 1-200 required'],422);
  $q=$pdo->prepare('SELECT id,channel_id,recommendation_code,source_snapshot_id,notes,status,created_at,updated_at FROM production_audit_risk_actions WHERE channel_id=? ORDER BY id DESC LIMIT '.(int)$limit);
  $q->execute([$channel]);$actions=$q->fetchAll(PDO::FETCH_ASSOC);
  $events=[];
  if($actions){
   $ids=array_map('intval',array_column($actions,'id'));
   $placeholders=implode(',',array_fill(0,count($ids),'?'));
   $e=$pdo->prepare('SELECT id,action_id,previous_status,new_status,notes,recorded_at FROM production_audit_risk_action_events WHERE action_id IN ('.$placeholders.') ORDER BY id DESC LIMIT 500');
   $e->execute($ids);$events=$e->fetchAll(PDO::FETCH_ASSOC);
  }
  json_response(['actions'=>$actions,'events'=>$events,'read_only'=>true,'no_automatic_actions'=>true,'event_limit'=>500]);
 }
 require_method('POST');require_write_token();
 $d=request_json();$op=$d['operation']??'';
 $notes=trim((string)($d['notes']??''));
 if(strlen($notes)<10||strlen($notes)>1000)json_response(['error'=>'Notes must be 10-1000 bytes'],422);
 if($op==='create'){
  $channel=filter_var($d['channel_id']??null,FILTER_VALIDATE_INT);
  $code=$d['recommendation_code']??'';
  $snapshot=$d['source_snapshot_id']??'';
  if($channel===false||$channel<1||!in_array($code,$codes,true)||!is_string($snapshot)||!preg_match('/^[a-f0-9]{32}$/D',$snapshot)||($d['confirmation']??'')!=='CREATE_AUDIT_ACTION')json_response(['error'=>'Invalid channel, recommendation, snapshot or confirmation'],422);
  $check=$pdo->prepare('SELECT 1 FROM production_audit_health_history WHERE channel_id=? AND snapshot_id=? LIMIT 1');$check->execute([$channel,$snapshot]);
  if(!$check->fetchColumn())json_response(['error'=>'Snapshot does not belong to channel'],422);
  $pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO production_audit_risk_actions(channel_id,recommendation_code,source_snapshot_id,notes,status) VALUES(?,?,?,?,'open')");
  $q->execute([$channel,$code,$snapshot,$notes]);$id=(int)$pdo->lastInsertId();
  $event=$pdo->prepare("INSERT INTO production_audit_risk_action_events(action_id,previous_status,new_status,notes) VALUES(?,NULL,'open',?)");$event->execute([$id,$notes]);
  $pdo->commit();json_response(['action_id'=>$id,'status'=>'open','automatic_actions'=>false]);
 }
 if($op==='status'){
  $id=filter_var($d['action_id']??null,FILTER_VALIDATE_INT);$status=$d['status']??'';
  if($id===false||$id<1||!in_array($status,$statuses,true)||($d['confirmation']??'')!=='UPDATE_AUDIT_ACTION')json_response(['error'=>'Invalid action, status or confirmation'],422);
  $pdo->beginTransaction();
  $q=$pdo->prepare('SELECT status FROM production_audit_risk_actions WHERE id=? FOR UPDATE');$q->execute([$id]);$previous=$q->fetchColumn();
  if($previous===false){$pdo->rollBack();json_response(['error'=>'Action not found'],404);}
  if($previous===$status){$pdo->rollBack();json_response(['error'=>'Status unchanged'],409);}
  $update=$pdo->prepare('UPDATE production_audit_risk_actions SET status=?,updated_at=UTC_TIMESTAMP() WHERE id=?');$update->execute([$status,$id]);
  $event=$pdo->prepare('INSERT INTO production_audit_risk_action_events(action_id,previous_status,new_status,notes) VALUES(?,?,?,?)');$event->execute([$id,$previous,$status,$notes]);
  $pdo->commit();json_response(['action_id'=>$id,'previous_status'=>$previous,'status'=>$status,'automatic_actions'=>false]);
 }
 json_response(['error'=>'Unknown operation'],422);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
