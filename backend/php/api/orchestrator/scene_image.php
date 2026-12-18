<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['scene_id']??null,FILTER_VALIDATE_INT);
$action=$d['action']??'';
if(!$id||$id<1||!in_array($action,['generate','approve'],true)||($d['confirmation']??'')!==($action==='generate'?'GENERATE_SCENE_IMAGE':'APPROVE_SCENE_IMAGE'))json_response(['error'=>'Explicit action confirmation required'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $q=$pdo->prepare("SELECT s.id,s.image_prompt,t.format_type,s.status FROM orchestrator_script_scenes s JOIN orchestrator_tasks t ON t.id=s.script_task_id WHERE s.id=? FOR UPDATE");
 $q->execute([$id]);$scene=$q->fetch();
 if(!$scene||$scene['status']!=='approved'){$pdo->rollBack();json_response(['error'=>'Approved scene required'],409);}
 $q=$pdo->prepare('SELECT status,filename FROM orchestrator_scene_images WHERE scene_id=? FOR UPDATE');$q->execute([$id]);$image=$q->fetch();
 if($action==='approve'){
  if(!$image||$image['status']!=='generated'){$pdo->rollBack();json_response(['error'=>'Generated image required'],409);}
  $q=$pdo->prepare("UPDATE orchestrator_scene_images SET status='approved' WHERE scene_id=? AND status='generated'");$q->execute([$id]);
  if($q->rowCount()!==1){$pdo->rollBack();json_response(['error'=>'Image no longer pending review'],409);}
  $audit=$pdo->prepare('INSERT INTO orchestrator_visual_review_audit(review_kind,scene_id,decision) VALUES(?,?,?)');
  $audit->execute(['image',$id,'approved']);$pdo->commit();
  json_response(['scene_id'=>$id,'status'=>'approved','filename'=>$image['filename'],'publishing_enabled'=>false]);
 }
 if($image){$pdo->rollBack();json_response(['error'=>'Image already generated or in progress'],409);}
 $q=$pdo->prepare("INSERT INTO orchestrator_scene_images(scene_id,status) VALUES(?,'generating')");$q->execute([$id]);$pdo->commit();
 $base=rtrim(app_config('AI_API_URL','http://127.0.0.1:8018'),'/');
 if(!in_array($base,['http://127.0.0.1:8018','http://localhost:8018'],true))throw new RuntimeException('Invalid local AI URL');
 $ch=curl_init($base.'/api/agents/images/generate');
 curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode(['prompt'=>$scene['image_prompt'],'aspect'=>$scene['format_type'],'seed'=>42,'reviewed'=>true],JSON_THROW_ON_ERROR),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>600,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-App-Token: '.app_config('APP_WRITE_TOKEN')]]);
 $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($raw)||$code!==200||strlen($raw)>16384)throw new RuntimeException('Local image generation unavailable');
 $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);$filename=$data['filename']??null;
 if(!is_string($filename)||!preg_match('/^ai_[a-f0-9]{24}\.png$/D',$filename))throw new RuntimeException('Invalid image output');
 $q=$pdo->prepare("UPDATE orchestrator_scene_images SET status='generated',filename=? WHERE scene_id=? AND status='generating'");$q->execute([$filename,$id]);
 json_response(['scene_id'=>$id,'status'=>'generated','filename'=>$filename,'requires_image_review'=>true,'publishing_enabled'=>false]);
}catch(Throwable $e){
 if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
 if($action==='generate'&&isset($pdo)){$q=$pdo->prepare("DELETE FROM orchestrator_scene_images WHERE scene_id=? AND status='generating'");$q->execute([$id]);}
 error_log('[NAYAK scene image] '.$e->getMessage());json_response(['error'=>'Scene image operation failed; check local model and logs'],503);
}
