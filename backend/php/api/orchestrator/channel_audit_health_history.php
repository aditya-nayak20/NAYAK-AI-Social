<?php
declare(strict_types=1);
/** Phase 112: manual, token-gated sampled audit health snapshots and read-only history. */
require_once __DIR__.'/../../config/bootstrap.php';
require_once __DIR__.'/../../services/production_audit_health_snapshot.php';
require_local_request();
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $limit=filter_var($_GET['limit']??100,FILTER_VALIDATE_INT);
  $channel=filter_var($_GET['channel_id']??0,FILTER_VALIDATE_INT);
  if($limit===false||$limit<1||$limit>200||$channel===false||$channel<0)json_response(['error'=>'Invalid limit or channel_id'],422);
  $sql="SELECT h.*,c.name AS channel_name FROM channel_audit_health_history h JOIN channels c ON c.id=h.channel_id";
  $args=[];
  if($channel>0){$sql.=' WHERE h.channel_id=?';$args[]=$channel;}
  $sql.=' ORDER BY h.id DESC LIMIT '.(int)$limit;
  $q=$pdo->prepare($sql);$q->execute($args);
  json_response(['history'=>$q->fetchAll(PDO::FETCH_ASSOC),'read_only'=>true,'manual_snapshots'=>true,'sampled'=>true]);
 }
 require_method('POST');require_write_token();
 $d=request_json();$limit=filter_var($d['limit']??null,FILTER_VALIDATE_INT);
 if($limit===false||$limit<1||$limit>500||($d['confirmation']??'')!=='RECORD_AUDIT_HEALTH_SNAPSHOT')json_response(['error'=>'Valid limit (1-500) and confirmation required'],422);
 $snapshot=calculate_production_audit_health($pdo,(int)$limit);
 $id=bin2hex(random_bytes(16));
 $pdo->beginTransaction();
 $q=$pdo->prepare('INSERT INTO channel_audit_health_history(snapshot_id,channel_id,sample_limit,reviewed_scripts,reviewed_scenes,reviewed_images,reviewed_videos,issue_scripts,issue_scenes,issue_images,issue_videos,snapshot_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
 foreach($snapshot['channels'] as $c){
  $q->execute([$id,$c['channel_id'],$limit,$c['reviewed']['scripts'],$c['reviewed']['scenes'],$c['reviewed']['images'],$c['reviewed']['videos'],$c['issues']['scripts'],$c['issues']['scenes'],$c['issues']['images'],$c['issues']['videos']]);
 }
 $pdo->commit();
 json_response(['snapshot_id'=>$id,'recorded_channels'=>count($snapshot['channels']),'sample_limit'=>$limit,'manual'=>true,'automatic_actions'=>false,'publishing_enabled'=>false]);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
