<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try{
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $id=filter_var($_GET['task_id']??null,FILTER_VALIDATE_INT);
  if(!$id||$id<1)json_response(['error'=>'Invalid script task'],422);
  $stmt=db()->prepare('SELECT s.id,s.scene_number,s.narration,s.image_prompt,s.status,i.status AS image_status,i.filename AS image_filename,iq.status AS image_queue_status,iq.attempts AS image_queue_attempts FROM orchestrator_script_scenes s LEFT JOIN orchestrator_scene_images i ON i.scene_id=s.id LEFT JOIN orchestrator_scene_image_queue iq ON iq.scene_id=s.id WHERE s.script_task_id=? ORDER BY s.scene_number');
  $stmt->execute([$id]);json_response(['scenes'=>$stmt->fetchAll(),'publishing_enabled'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['task_id']??null,FILTER_VALIDATE_INT);
 if(!$id||$id<1||($d['confirmation']??'')!=='PLAN_SCENES')json_response(['error'=>'Explicit scene planning confirmation required'],422);
 $pdo=db();$pdo->beginTransaction();
 $stmt=$pdo->prepare("SELECT t.topic,t.result_json,q.status AS review_status,cp.niche FROM orchestrator_tasks t JOIN orchestrator_quality_reviews q ON q.task_id=t.id JOIN projects p ON p.id=t.project_id LEFT JOIN channel_ai_profiles cp ON cp.channel_id=p.channel_id WHERE t.id=? AND t.agent='script' AND t.status='awaiting_review' FOR UPDATE");
 $stmt->execute([$id]);$task=$stmt->fetch();
 if(!$task||$task['review_status']!=='approved'){$pdo->rollBack();json_response(['error'=>'Human-approved Script required'],409);}
 $stmt=$pdo->prepare('SELECT COUNT(*) FROM orchestrator_script_scenes WHERE script_task_id=?');$stmt->execute([$id]);
 if((int)$stmt->fetchColumn()>0){$pdo->rollBack();json_response(['error'=>'Scenes already planned; review existing scenes'],409);}
 $result=json_decode($task['result_json']??'',true);
 $draft=trim((string)($result['draft']??''));
 if($draft===''){$pdo->rollBack();json_response(['error'=>'Empty script'],422);}
 // Deterministic segmentation: no fabricated visuals or unsupported claims.
 $paragraphs=preg_split('/\R\s*\R/u',$draft,-1,PREG_SPLIT_NO_EMPTY);
 if(!$paragraphs)$paragraphs=[$draft];
 $segments=[];
 foreach($paragraphs as $paragraph){
  $paragraph=trim($paragraph);
  if($paragraph==='')continue;
  foreach(mb_str_split($paragraph,450) as $piece){if(trim($piece)!=='')$segments[]=trim($piece);}
 }
 if(count($segments)>8){
  $size=(int)ceil(count($segments)/8);$segments=array_map(fn($chunk)=>implode(' ', $chunk),array_chunk($segments,$size));
 }
 if(count($segments)<1||count($segments)>8){$pdo->rollBack();json_response(['error'=>'Script cannot be divided into 1–8 scenes'],422);}
 $insert=$pdo->prepare('INSERT INTO orchestrator_script_scenes(script_task_id,scene_number,narration,image_prompt) VALUES(?,?,?,?)');
 foreach($segments as $i=>$segment){
  $excerpt=mb_substr(preg_replace('/\s+/u',' ',$segment),0,170);
  $prompt=mb_substr('Original cinematic illustration for '.$task['topic'].'. Channel niche: '.($task['niche']?:'General').'. Scene '.($i+1).': '.$excerpt.'. No logos, text overlays, recognizable celebrities or copyrighted characters.',0,600);
  $insert->execute([$id,$i+1,$segment,$prompt]);
 }
 $event=$pdo->prepare("INSERT INTO orchestrator_events(task_id,event_type,detail) VALUES(?,'scenes_planned',?)");
 $event->execute([$id,count($segments).' draft scenes created; review required']);
 $pdo->commit();json_response(['task_id'=>$id,'scene_count'=>count($segments),'status'=>'pending_review','publishing_enabled'=>false],201);
}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();server_error($e);}
