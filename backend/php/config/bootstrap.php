<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function require_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) json_response(['error' => 'Method not allowed'], 405);
}
function request_json(): array {
    $raw = file_get_contents('php://input');
    if (strlen($raw) > 65536) json_response(['error' => 'Request too large'], 413);
    $value = json_decode($raw, true);
    if (!is_array($value)) json_response(['error' => 'Invalid JSON'], 400);
    return $value;
}
function require_local_request(): void {
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($remote, ['127.0.0.1', '::1'], true)) json_response(['error' => 'Local-only API'], 403);
}
function require_write_token(): void {
    require_local_request();
    $expected = app_config('APP_WRITE_TOKEN');
    $provided = $_SERVER['HTTP_X_APP_TOKEN'] ?? '';
    if (strlen($expected) < 24 || !hash_equals($expected, $provided)) json_response(['error' => 'Write token missing or invalid'], 403);
}
function server_error(Throwable $e): never {
    error_log('[NAYAK] ' . $e->getMessage());
    json_response(['error' => 'Server error'], 500);
}
