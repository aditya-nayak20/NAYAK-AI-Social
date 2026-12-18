<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../services/youtube_upload.php';
require_method('POST');
require_write_token();
$body=request_json();
$id=filter_var($body['upload_id'] ?? null,FILTER_VALIDATE_INT);
$confirmation=(string)($body['confirmation'] ?? '');
if (!$id || $id < 1 || $confirmation !== 'UPLOAD_PRIVATE') json_response(['error'=>'Explicit private upload confirmation required'],422);
if (app_config('ENABLE_YOUTUBE_UPLOAD') !== '1') json_response(['error'=>'YouTube upload disabled in configuration'],403);
try {
    $pdo=db();
    $pdo->beginTransaction();
    $stmt=$pdo->prepare("SELECT u.*, c.enabled, c.platform FROM youtube_uploads u JOIN channels c ON c.id=u.channel_id WHERE u.id=? FOR UPDATE");
    $stmt->execute([$id]);
    $job=$stmt->fetch();
    if (!$job || $job['status']!=='pending_review' || !$job['enabled'] || $job['platform']!=='youtube') {
        $pdo->rollBack();json_response(['error'=>'Upload not pending or YouTube channel not connected'],409);
    }
    youtube_video_file($job['filename']);
    $stmt=$pdo->prepare("UPDATE youtube_uploads SET status='uploading' WHERE id=?");
    $stmt->execute([$id]);
    $pdo->commit();
    try {
        $videoId=youtube_upload_private((int)$job['channel_id'],$job['filename'],$job['title'],$job['description']);
        $stmt=$pdo->prepare("UPDATE youtube_uploads SET status='uploaded',youtube_video_id=? WHERE id=?");
        $stmt->execute([$videoId,$id]);
        json_response(['status'=>'uploaded','privacy'=>'private','video_id'=>$videoId]);
    } catch (Throwable $e) {
        error_log('[NAYAK YouTube Upload] '.$e->getMessage());
        $stmt=$pdo->prepare("UPDATE youtube_uploads SET status='failed',error_message='Check logs and YouTube Studio before retrying' WHERE id=?");
        $stmt->execute([$id]);
        json_response(['error'=>'Upload failed or status uncertain. Check YouTube Studio before retrying.'],502);
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    server_error($e);
}
