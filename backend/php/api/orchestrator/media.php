<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
 if ($_SERVER['REQUEST_METHOD']==='GET') {
  require_local_request();
  $rows=db()->query('SELECT id,project_id,format_type,voice_language,status,output_filename,error_message,created_at FROM orchestrator_media_jobs ORDER BY id DESC LIMIT 100')->fetchAll();
  json_response(['jobs'=>$rows,'publishing_enabled'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $project=filter_var($d['project_id']??null,FILTER_VALIDATE_INT);
 $narration=trim((string)($d['narration']??''));
 $images=$d['images']??[];$captions=$d['captions']??[];
 $format=$d['format']??'shorts';$language=$d['language']??'hi';$seconds=filter_var($d['scene_seconds']??5,FILTER_VALIDATE_INT);
 if (!$project||$project<1||$narration===''||mb_strlen($narration)>3000||!is_array($images)||!array_is_list($images)||count($images)<1||count($images)>30||!is_array($captions)||!array_is_list($captions)||count($captions)>30||($captions&&count($captions)!==count($images))||!in_array($format,['shorts','long'],true)||!in_array($language,['hi','en'],true)||$seconds===false||$seconds<2||$seconds>30) json_response(['error'=>'Invalid media job'],422);
 foreach(array_merge($images,$captions) as $value) {
  if (!is_string($value)||strlen($value)>180) json_response(['error'=>'Invalid image or caption'],422);
 }
 foreach($images as $image)if(!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,99}$/D',$image))json_response(['error'=>'Invalid staged filename'],422);
 $stmt=db()->prepare('SELECT id FROM projects WHERE id=?');$stmt->execute([$project]);
 if(!$stmt->fetch())json_response(['error'=>'Project not found'],404);
 $stmt=db()->prepare('INSERT INTO orchestrator_media_jobs(project_id,narration,images_json,captions_json,format_type,voice_language,scene_seconds) VALUES(?,?,?,?,?,?,?)');
 $stmt->execute([$project,$narration,json_encode($images,JSON_THROW_ON_ERROR),json_encode($captions,JSON_THROW_ON_ERROR),$format,$language,$seconds]);
 json_response(['job_id'=>(int)db()->lastInsertId(),'status'=>'pending_review'],201);
} catch(Throwable $e){server_error($e);}
