<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../services/youtube_oauth.php';
require_method('POST');
require_write_token();
$body = request_json();
$id = filter_var($body['channel_id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) json_response(['error'=>'Invalid channel ID'],422);
try {
    $result = youtube_refresh((int)$id);
    json_response($result);
} catch (Throwable $e) {
    error_log('[NAYAK YouTube Refresh] '.$e->getMessage());
    json_response(['error'=>'Refresh failed. Reconnect channel if authorization has expired.'],502);
}
