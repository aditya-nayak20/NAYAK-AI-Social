<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('POST');require_write_token();$d=request_json();
$id=filter_var($d['channel_id']??null,FILTER_VALIDATE_INT);$paused=$d['paused']??null;
if(!$id||$id<1||!is_bool($paused)||($d['confirmation']??'')!=='CHANGE_PRODUCTION_STATE')json_response(['error'=>'Explicit production control confirmation required'],422);
try{
 $pdo=db();$q=$pdo->prepare('SELECT id FROM channels WHERE id=?');$q->execute([$id]);if(!$q->fetch())json_response(['error'=>'Channel not found'],404);
 $q=$pdo->prepare('INSERT INTO channel_production_controls(channel_id,paused) VALUES(?,?) ON DUPLICATE KEY UPDATE paused=VALUES(paused)');$q->execute([$id,(int)$paused]);
 json_response(['channel_id'=>$id,'paused'=>$paused,'note'=>'Pauses new scene image worker claims only; already-running jobs and other workers are unaffected.','publishing_enabled'=>false]);
}catch(Throwable $e){server_error($e);}
