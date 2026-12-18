<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../services/youtube_upload.php';
try {
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        require_local_request();
        $jobs=db()->query("SELECT u.id,u.channel_id,c.name AS channel_name,u.filename,u.title,u.status,u.youtube_video_id,u.created_at FROM youtube_uploads u JOIN channels c ON c.id=u.channel_id ORDER BY u.id DESC LIMIT 100")->fetchAll();
        json_response(['uploads'=>$jobs,'automatic_uploads_enabled'=>false]);
    }
    require_method('POST');
    require_write_token();
    $body=request_json();
    $channelId=filter_var($body['channel_id'] ?? null,FILTER_VALIDATE_INT);
    $filename=(string)($body['filename'] ?? '');
    $title=trim((string)($body['title'] ?? ''));
    $description=trim((string)($body['description'] ?? ''));
    if (!$channelId || $channelId < 1 || $title==='' || mb_strlen($title)>100 || mb_strlen($description)>5000) json_response(['error'=>'Invalid channel, title or description'],422);
    youtube_video_file($filename);
    $stmt=db()->prepare("SELECT id FROM channels WHERE id=? AND platform='youtube' AND enabled=1");
    $stmt->execute([$channelId]);
    if (!$stmt->fetch()) json_response(['error'=>'Connected YouTube channel required'],422);
    $stmt=db()->prepare("INSERT INTO youtube_uploads(channel_id,filename,title,description) VALUES(?,?,?,?)");
    $stmt->execute([$channelId,$filename,$title,$description]);
    json_response(['id'=>(int)db()->lastInsertId(),'status'=>'pending_review','privacy'=>'private'],201);
} catch (InvalidArgumentException $e) { json_response(['error'=>$e->getMessage()],422); }
catch (Throwable $e) { server_error($e); }
