<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
function youtube_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('nayak_yt_oauth');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function youtube_redirect_uri(): string {
    $uri = app_config('YOUTUBE_REDIRECT_URI');
    if (!preg_match('~^http://localhost(?::[0-9]+)?/|^http://127\.0\.0\.1(?::[0-9]+)?/~', $uri)) {
        throw new RuntimeException('Configure a localhost YOUTUBE_REDIRECT_URI');
    }
    return $uri;
}
function youtube_client(): array {
    $id = app_config('GOOGLE_CLIENT_ID');
    $secret = app_config('GOOGLE_CLIENT_SECRET');
    if (!$id || !$secret) throw new RuntimeException('Google OAuth credentials are missing');
    return [$id,$secret];
}
function youtube_http(string $url, array $fields = [], string $bearer = ''): array {
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer !== '') $headers[] = 'Authorization: Bearer '.$bearer;
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25,CURLOPT_CONNECTTIMEOUT=>10,
        CURLOPT_HTTPHEADER=>$headers,CURLOPT_FOLLOWLOCATION=>false,
    ]);
    if ($fields) {
        curl_setopt($ch,CURLOPT_POST,true);
        curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($fields));
    }
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch,CURLINFO_HTTP_CODE);
    if ($body === false || $status < 200 || $status >= 300) {
        curl_close($ch);
        throw new RuntimeException('Google API request failed');
    }
    curl_close($ch);
    $json = json_decode((string)$body,true);
    if (!is_array($json)) throw new RuntimeException('Invalid Google API response');
    return $json;
}
function youtube_encrypt(array $tokens): string {
    $raw = base64_decode(app_config('TOKEN_ENCRYPTION_KEY'),true);
    if ($raw === false || strlen($raw) !== 32) throw new RuntimeException('TOKEN_ENCRYPTION_KEY must be a base64 encoded 32-byte key');
    $nonce = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt(json_encode($tokens,JSON_THROW_ON_ERROR),'aes-256-gcm',$raw,OPENSSL_RAW_DATA,$nonce,$tag);
    if ($cipher === false) throw new RuntimeException('Token encryption failed');
    return base64_encode($nonce.$tag.$cipher);
}
function youtube_local_only(): void {
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '',['127.0.0.1','::1'],true)) {
        http_response_code(403);exit('Local access only');
    }
}
