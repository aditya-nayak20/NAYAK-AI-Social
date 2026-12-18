<?php
declare(strict_types=1);
require_once __DIR__.'/../../config/bootstrap.php';
require_method('GET');require_local_request();
try{$q=db()->query("SELECT a.media_job_id,a.status,a.youtube_video_id,a.error_message,a.started_at,a.finished_at,c.name AS channel_name FROM youtube_upload_attempts a JOIN channels c ON c.id=a.channel_id ORDER BY a.started_at DESC LIMIT 100");json_response(['attempts'=>$q->fetchAll(),'automatic_uploads'=>false]);}catch(Throwable $e){server_error($e);}
