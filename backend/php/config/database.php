<?php
declare(strict_types=1);
function app_env(): array {
    static $values = null;
    if ($values !== null) return $values;
    $values = [];
    $file = dirname(__DIR__, 3) . '/config/.env';
    if (is_file($file)) {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $values[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
        }
    }
    return $values;
}
function app_config(string $key, string $fallback = ''): string {
    $v = getenv($key);
    if ($v !== false) return (string)$v;
    return app_env()[$key] ?? $fallback;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $host = app_config('DB_HOST', '127.0.0.1');
    $port = app_config('DB_PORT', '3306');
    $name = app_config('DB_NAME', 'nayak_ai_social');
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", app_config('DB_USER', 'root'), app_config('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
