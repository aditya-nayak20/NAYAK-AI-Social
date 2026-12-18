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
    $pdo=db();
    $pdo->beginTransaction();
    $stmt=$pdo->prepare("SELECT id FROM channels WHERE id=? AND platform='youtube' FOR UPDATE");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) { $pdo->rollBack();json_response(['error'=>'Channel record not found'],404); }
    $stmt=$pdo->prepare('SELECT token_ciphertext FROM youtube_connections WHERE channel_id=?');
    $stmt->execute([$id]);
    $ciphertext=$stmt->fetchColumn();
    $stmt=$pdo->prepare('DELETE FROM youtube_connections WHERE channel_id=?');
    $stmt->execute([$id]);
    $stmt=$pdo->prepare("UPDATE channels SET enabled=0,external_id=NULL WHERE id=? AND platform='youtube'");
    $stmt->execute([$id]);
    $pdo->commit();
    $revoked=false;
    if (is_string($ciphertext)) {
        try {
            $tokens=youtube_decrypt($ciphertext);
            $token=(string)($tokens['refresh_token'] ?? $tokens['access_token'] ?? '');
            if ($token !== '') {
                $ch=curl_init('https://oauth2.googleapis.com/revoke');
                curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['token'=>$token]),
                    CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false]);
                curl_exec($ch);
                $revoked=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE)===200;
                curl_close($ch);
            }
        } catch (Throwable $e) { error_log('[NAYAK YouTube Revoke] '.$e->getMessage()); }
    }
    json_response(['status'=>'disconnected','google_revocation_confirmed'=>$revoked,
        'note'=>$revoked?'Local credentials deleted and Google token revoked.':'Local credentials deleted; revoke app access in Google Account settings if needed.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    server_error($e);
}
