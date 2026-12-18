<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
try{
 $pdo=db();
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $q=$pdo->query("SELECT m.id AS media_job_id,m.project_id,p.title AS project_title,c.name AS channel_name,c.platform,m.status AS render_status,m.output_filename,r.decision,r.notes,r.reviewed_at FROM orchestrator_media_jobs m JOIN projects p ON p.id=m.project_id LEFT JOIN channels c ON c.id=p.channel_id LEFT JOIN orchestrator_video_final_reviews r ON r.media_job_id=m.id WHERE m.status='rendered' ORDER BY m.id DESC LIMIT 100");
  json_response(['videos'=>$q->fetchAll(),'publishing_enabled'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['media_job_id']??null,FILTER_VALIDATE_INT);$decision=$d['decision']??null;
 $notes=trim((string)($d['notes']??''));
 if(!$id||$id<1||!in_array($decision,['approved','rejected'],true)||mb_strlen($notes)>1000||($decision==='rejected'&&$notes==='')||($d['confirmation']??'')!=='REVIEW_RENDERED_VIDEO')json_response(['error'=>'Valid explicit final review required'],422);
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT output_filename FROM orchestrator_media_jobs WHERE id=? AND status='rendered' FOR UPDATE");$q->execute([$id]);$filename=$q->fetchColumn();
 if(!is_string($filename)||!preg_match('/^render_[a-f0-9]{20}\.mp4$/D',$filename)){$pdo->rollBack();json_response(['error'=>'Rendered video required'],409);}
 $q=$pdo->prepare('SELECT media_job_id FROM orchestrator_video_final_reviews WHERE media_job_id=? FOR UPDATE');$q->execute([$id]);
 if($q->fetch()){$pdo->rollBack();json_response(['error'=>'Final decision already recorded'],409);}
 $q=$pdo->prepare('INSERT INTO orchestrator_video_final_reviews(media_job_id,decision,notes) VALUES(?,?,?)');$q->execute([$id,$decision,$notes]);
 $pdo->commit();json_response(['media_job_id'=>$id,'decision'=>$decision,'publishing_enabled'=>false,'next_step'=>'Manual publishing preparation only']);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
