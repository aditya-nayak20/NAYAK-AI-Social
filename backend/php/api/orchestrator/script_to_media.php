<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
$fromScenes=($d['use_approved_scenes']??false)===true;
$images=$fromScenes?[]:($d['images']??[]);$captions=$fromScenes?[]:($d['captions']??[]);
$confirmation=$d['confirmation']??'';
if(!$id||$id<1||$confirmation!=='STAGE_APPROVED_SCRIPT'||!is_array($images)||!array_is_list($images)||(!$fromScenes&&count($images)<1)||count($images)>30||!is_array($captions)||!array_is_list($captions)||count($captions)>30||($captions&&count($captions)!==count($images)))json_response(['error'=>'Approved script, staged images and explicit confirmation required'],422);
foreach($images as $image)if(!is_string($image)||!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}$/D',$image))json_response(['error'=>'Invalid staged image filename'],422);
foreach($captions as $caption)if(!is_string($caption)||mb_strlen($caption)>180)json_response(['error'=>'Invalid caption'],422);
try{
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare("SELECT t.id,t.project_id,t.format_type,t.result_json,q.status AS quality_status,cp.voice_language,cp.scene_seconds FROM orchestrator_tasks t JOIN orchestrator_quality_reviews q ON q.task_id=t.id JOIN projects p ON p.id=t.project_id LEFT JOIN channel_ai_profiles cp ON cp.channel_id=p.channel_id WHERE t.id=? AND t.agent='script' AND t.status='awaiting_review' FOR UPDATE");
 $stmt->execute([$id]);$task=$stmt->fetch();
 if(!$task||$task['quality_status']!=='approved'){$pdo->rollBack();json_response(['error'=>'Script must have explicit approved quality review'],409);}
 $existing=$pdo->prepare('SELECT media_job_id FROM orchestrator_script_media_links WHERE script_task_id=?');$existing->execute([$id]);
 if($existing->fetch()){$pdo->rollBack();json_response(['error'=>'Script already staged for media production'],409);}
 if($fromScenes){
  $sceneStmt=$pdo->prepare("SELECT s.id,s.status AS scene_status,i.status AS image_status,i.filename FROM orchestrator_script_scenes s LEFT JOIN orchestrator_scene_images i ON i.scene_id=s.id WHERE s.script_task_id=? ORDER BY s.scene_number");
  $sceneStmt->execute([$id]);$sceneRows=$sceneStmt->fetchAll();
  if(!$sceneRows||count($sceneRows)>30){$pdo->rollBack();json_response(['error'=>'Scene plan required'],409);}
  foreach($sceneRows as $scene){
   if($scene['scene_status']!=='approved'||$scene['image_status']!=='approved'||!is_string($scene['filename'])||!preg_match('/^ai_[a-f0-9]{24}\\.png$/D',$scene['filename'])){$pdo->rollBack();json_response(['error'=>'Every scene and image must be approved'],409);}
   $images[]=$scene['filename'];
  }
 }
 $result=json_decode($task['result_json']??'',true);
 $narration=$result['draft']??null;
 if(!is_string($narration)||trim($narration)===''||mb_strlen($narration)>3000){$pdo->rollBack();json_response(['error'=>'Script exceeds media narration limit (3000 characters) or is empty; edit script before staging'],422);}
 $language=in_array($task['voice_language'],['hi','en'],true)?$task['voice_language']:'hi';
 $seconds=(int)($task['scene_seconds']?:5);
 if($seconds<2||$seconds>30)$seconds=5;
 $stmt=$pdo->prepare('INSERT INTO orchestrator_media_jobs(project_id,narration,images_json,captions_json,format_type,voice_language,scene_seconds) VALUES(?,?,?,?,?,?,?)');
 $stmt->execute([(int)$task['project_id'],trim($narration),json_encode($images,JSON_THROW_ON_ERROR),json_encode($captions,JSON_THROW_ON_ERROR),$task['format_type'],$language,$seconds]);
 $job=(int)$pdo->lastInsertId();
 $stmt=$pdo->prepare('INSERT INTO orchestrator_script_media_links(script_task_id,media_job_id) VALUES(?,?)');$stmt->execute([$id,$job]);
 $stmt=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'media_staged',?)");
 $stmt->execute([$id,'Media job #'.$job.' created pending separate approval']);
 $pdo->commit();json_response(['script_task_id'=>$id,'media_job_id'=>$job,'status'=>'pending_review','publishing_enabled'=>false],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
