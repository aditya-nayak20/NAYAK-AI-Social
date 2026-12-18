<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['schedule_id']??null,FILTER_VALIDATE_INT);
$enabled=$d['enabled']??null;
if(!$id||$id<1||!is_bool($enabled))json_response(['error'=>'Invalid schedule toggle'],422);
try{
 $stmt=db()->prepare('UPDATE channel_content_schedules SET enabled=? WHERE id=?');
 $stmt->execute([(int)$enabled,$id]);
 if(!$stmt->rowCount()) {
  $check=db()->prepare('SELECT id FROM channel_content_schedules WHERE id=?');$check->execute([$id]);
  if(!$check->fetch())json_response(['error'=>'Schedule not found'],404);
 }
 json_response(['schedule_id'=>$id,'enabled'=>$enabled,'automatic_publishing'=>false]);
}catch(Throwable $e){server_error($e);}
