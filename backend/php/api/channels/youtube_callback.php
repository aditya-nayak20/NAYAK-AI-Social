<?php
declare(strict_types=1);
require_once __DIR__ . '/../../services/youtube_oauth.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
youtube_local_only();
youtube_session();
$pending = $_SESSION['youtube_pending'] ?? null;
unset($_SESSION['youtube_pending']);
function finish_oauth(string $message,int $code=200): never {
    http_response_code($code);
    echo '<!doctype html><html><meta charset="utf-8"><title>YouTube Connection</title><body style="font:16px system-ui;margin:3rem"><h1>YouTube Connection</h1><p>'.htmlspecialchars($message,ENT_QUOTES,'UTF-8').'</p><p><a href="../../../../frontend/pages/channels/">Return to Channel Manager</a></p></body></html>';
    exit;
}
if (isset($_GET['error'])) finish_oauth('Google authorization was cancelled or denied.',400);
if (!is_array($pending) || time()-(int)$pending['created']>600 ||
    !isset($_GET['state'],$_GET['code']) || !is_string($_GET['state']) || !is_string($_GET['code']) ||
    !hash_equals($pending['state'],$_GET['state'])) finish_oauth('Invalid or expired OAuth session. Please retry.',403);
try {
    [$clientId,$clientSecret] = youtube_client();
    $tokens = youtube_http('https://oauth2.googleapis.com/token',[
        'code'=>$_GET['code'],'client_id'=>$clientId,'client_secret'=>$clientSecret,
        'redirect_uri'=>youtube_redirect_uri(),'grant_type'=>'authorization_code',
        'code_verifier'=>$pending['verifier']
    ]);
    if (empty($tokens['access_token'])) throw new RuntimeException('No access token');
    $data = youtube_http('https://www.googleapis.com/youtube/v3/channels?part=snippet&mine=true&maxResults=1',[],$tokens['access_token']);
    $item = $data['items'][0] ?? null;
    if (!is_array($item) || empty($item['id'])) throw new RuntimeException('No YouTube channel found on this account');
    $encrypted = youtube_encrypt($tokens);
    $pdo = db();
    $pdo->beginTransaction();
    $stmt=$pdo->prepare("UPDATE channels SET external_id=?, enabled=1, name=? WHERE id=? AND platform='youtube'");
    $stmt->execute([(string)$item['id'],mb_substr((string)($item['snippet']['title'] ?? 'YouTube Channel'),0,150),(int)$pending['channel_id']]);
    if ($stmt->rowCount() < 1) {
        $check=$pdo->prepare("SELECT id FROM channels WHERE id=? AND platform='youtube'");
        $check->execute([(int)$pending['channel_id']]);
        if (!$check->fetch()) throw new RuntimeException('Channel record missing');
    }
    $stmt=$pdo->prepare("INSERT INTO youtube_connections(channel_id,google_channel_id,token_ciphertext) VALUES(?,?,?) ON DUPLICATE KEY UPDATE google_channel_id=VALUES(google_channel_id),token_ciphertext=VALUES(token_ciphertext)");
    $stmt->execute([(int)$pending['channel_id'],(string)$item['id'],$encrypted]);
    $pdo->commit();
    finish_oauth('YouTube channel connected successfully. Video uploading remains disabled.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[NAYAK OAuth] '.$e->getMessage());
    finish_oauth('Could not connect YouTube. Check credentials, permissions, migration and PHP logs.',500);
}
