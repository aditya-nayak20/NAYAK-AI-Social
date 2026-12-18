<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $id=filter_var($_GET['channel_id']??null,FILTER_VALIDATE_INT);
  if(!$id||$id<1)json_response(['error'=>'Invalid channel'],422);
  $stmt=db()->prepare('SELECT c.id,c.name,c.platform,p.niche,p.language,p.video_format,p.voice_language,p.scene_seconds,p.content_instructions FROM channels c LEFT JOIN channel_ai_profiles p ON p.channel_id=c.id WHERE c.id=?');
  $stmt->execute([$id]);$row=$stmt->fetch();
  if(!$row)json_response(['error'=>'Channel not found'],404);
  json_response(['profile'=>$row,'publishing_enabled'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $id=filter_var($d['channel_id']??null,FILTER_VALIDATE_INT);
 $niche=trim((string)($d['niche']??''));$language=$d['language']??'';$format=$d['video_format']??'';
 $voice=$d['voice_language']??'';$seconds=filter_var($d['scene_seconds']??null,FILTER_VALIDATE_INT);
 $instructions=trim((string)($d['content_instructions']??''));
 if(!$id||$id<1||$niche===''||mb_strlen($niche)>150||!in_array($language,['Hindi','English','Rajasthani'],true)||!in_array($format,['shorts','long'],true)||!in_array($voice,['hi','en'],true)||$seconds===false||$seconds<2||$seconds>30||mb_strlen($instructions)>1000)
  json_response(['error'=>'Invalid channel AI profile'],422);
 $stmt=db()->prepare('SELECT id FROM channels WHERE id=?');$stmt->execute([$id]);
 if(!$stmt->fetch())json_response(['error'=>'Channel not found'],404);
 $stmt=db()->prepare('INSERT INTO channel_ai_profiles(channel_id,niche,language,video_format,voice_language,scene_seconds,content_instructions) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE niche=VALUES(niche),language=VALUES(language),video_format=VALUES(video_format),voice_language=VALUES(voice_language),scene_seconds=VALUES(scene_seconds),content_instructions=VALUES(content_instructions)');
 $stmt->execute([$id,$niche,$language,$format,$voice,$seconds,$instructions]);
 json_response(['channel_id'=>$id,'status'=>'saved','publishing_enabled'=>false]);
} catch(Throwable $e){server_error($e);}
