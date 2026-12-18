<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
 if($_SERVER['REQUEST_METHOD']==='GET'){
  require_local_request();
  $rows=db()->query('SELECT s.id,s.project_id,p.title AS project_title,c.name AS channel_name,s.topic,s.format_type,s.interval_hours,s.next_run_at,s.enabled FROM channel_content_schedules s JOIN projects p ON p.id=s.project_id JOIN channels c ON c.id=p.channel_id ORDER BY s.id DESC LIMIT 100')->fetchAll();
  json_response(['schedules'=>$rows,'automatic_publishing'=>false]);
 }
 require_method('POST');require_write_token();$d=request_json();
 $project=filter_var($d['project_id']??null,FILTER_VALIDATE_INT);
 $topic=trim((string)($d['topic']??''));$format=$d['format']??'shorts';
 $hours=filter_var($d['interval_hours']??null,FILTER_VALIDATE_INT);
 $next=(string)($d['next_run_at_utc']??'');
 $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$next,new DateTimeZone('UTC'));
 if(!$project||$project<1||$topic===''||mb_strlen($topic)>300||!in_array($format,['shorts','long'],true)||$hours===false||$hours<1||$hours>720||!$dt||$dt->format('Y-m-d\TH:i:s\Z')!==$next||$dt<=new DateTimeImmutable('now',new DateTimeZone('UTC')))json_response(['error'=>'Invalid schedule fields'],422);
 $stmt=db()->prepare('SELECT id FROM projects WHERE id=?');$stmt->execute([$project]);if(!$stmt->fetch())json_response(['error'=>'Project not found'],404);
 $stmt=db()->prepare('INSERT INTO channel_content_schedules(project_id,topic,format_type,interval_hours,next_run_at,enabled) VALUES(?,?,?,?,?,0)');
 $stmt->execute([$project,$topic,$format,$hours,$dt->format('Y-m-d H:i:s')]);
 json_response(['schedule_id'=>(int)db()->lastInsertId(),'enabled'=>false,'status'=>'created_disabled'],201);
} catch(Throwable $e){server_error($e);}
