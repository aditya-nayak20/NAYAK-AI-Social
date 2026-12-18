<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../services/youtube_oauth.php';
require_method('POST');
require_write_token();
try {
    [$clientId] = youtube_client();
    $redirect = youtube_redirect_uri();
    $body = request_json();
    $channelId = filter_var($body['channel_id'] ?? null,FILTER_VALIDATE_INT);
    if (!$channelId || $channelId < 1) json_response(['error'=>'Invalid channel ID'],422);
    $stmt = db()->prepare("SELECT id FROM channels WHERE id=? AND platform='youtube'");
    $stmt->execute([$channelId]);
    if (!$stmt->fetch()) json_response(['error'=>'YouTube channel record not found'],404);
    youtube_session();
    session_regenerate_id(true);
    $state = bin2hex(random_bytes(24));
    $verifier = rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
    $_SESSION['youtube_pending']=['state'=>$state,'verifier'=>$verifier,'channel_id'=>$channelId,'created'=>time()];
    $challenge = rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
    $query = http_build_query([
        'client_id'=>$clientId,'redirect_uri'=>$redirect,'response_type'=>'code',
        'scope'=>'https://www.googleapis.com/auth/youtube.readonly'.(app_config('ENABLE_YOUTUBE_UPLOAD') === '1' ? ' https://www.googleapis.com/auth/youtube.upload' : ''),
        'access_type'=>'offline','prompt'=>'consent','state'=>$state,
        'code_challenge'=>$challenge,'code_challenge_method'=>'S256'
    ],'','&',PHP_QUERY_RFC3986);
    json_response(['authorization_url'=>'https://accounts.google.com/o/oauth2/v2/auth?'.$query]);
} catch (Throwable $e) { server_error($e); }
