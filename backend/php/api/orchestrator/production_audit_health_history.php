<?php
declare(strict_types=1);
/** Phase 112: localhost-only history and explicit manual snapshot. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/production_audit_health_snapshot.php';
require_local_request();
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
  $channelRaw=$_GET['channel_id']??null;
  $channelId=$channelRaw===null||$channelRaw===''?null:filter_var($channelRaw,FILTER_VALIDATE_INT);
  if($limit===false||$limit<1||$limit>300||($channelId!==null&&($channelId===false||$channelId<1)))json_response(['error'=>'Invalid limit or channel_id'],422);
  $sql="SELECT h.id,h.snapshot_id,h.channel_id,c.name AS channel_name,h.sample_limit,h.reviewed_scripts,h.reviewed_scenes,h.reviewed_images,h.reviewed_videos,h.issues_scripts,h.issues_scenes,h.issues_images,h.issues_videos,h.sampled_at FROM production_audit_health_history h JOIN channels c ON c.id=h.channel_id";
  $params=[];if($channelId!==null){$sql.=' WHERE h.channel_id=?';$params[]=$channelId;}
  $sql.=' ORDER BY h.sampled_at DESC,h.id DESC LIMIT '.(int)$limit;
  $q=$pdo->prepare($sql);$q->execute($params);
  json_response(['history'=>$q->fetchAll(PDO::FETCH_ASSOC),'read_only'=>true,'automatic_snapshot'=>false,'sampled'=>true]);
 }
 require_method('POST');require_write_token();
 $data=request_json();
 $limit=filter_var($data['limit']??null,FILTER_VALIDATE_INT);
 if($limit===false||$limit<1||$limit>500||($data['confirmation']??'')!=='RECORD_AUDIT_HEALTH_SNAPSHOT')json_response(['error'=>'Valid limit and explicit confirmation required'],422);
 $report=calculate_production_audit_health($pdo,(int)$limit);
 $snapshotId=bin2hex(random_bytes(16));
 $pdo->beginTransaction();
 $insert=$pdo->prepare("INSERT INTO production_audit_health_history(snapshot_id,channel_id,sample_limit,reviewed_scripts,reviewed_scenes,reviewed_images,reviewed_videos,issues_scripts,issues_scenes,issues_images,issues_videos,sampled_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())");
 foreach($report['channels'] as $c){
  $r=$c['reviewed'];$i=$c['issues'];
  $insert->execute([$snapshotId,$c['channel_id'],$limit,$r['scripts'],$r['scenes'],$r['images'],$r['videos'],$i['scripts'],$i['scenes'],$i['images'],$i['videos']]);
 }
 $pdo->commit();
 json_response(['snapshot_id'=>$snapshotId,'recorded'=>count($report['channels']),'sample_limit'=>$limit,'automatic_actions'=>false,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
