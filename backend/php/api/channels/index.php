<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        require_local_request();
        json_response(['channels' => db()->query('SELECT id, name, platform, enabled, created_at FROM channels ORDER BY id DESC LIMIT 100')->fetchAll()]);
    }
    require_method('POST');
    require_write_token();
    $data = request_json();
    $name = trim((string)($data['name'] ?? ''));
    $platform = (string)($data['platform'] ?? '');
    if ($name === '' || strlen($name) > 150 || !in_array($platform, ['youtube','facebook','instagram'], true)) json_response(['error' => 'Invalid channel'], 422);
    $stmt = db()->prepare('INSERT INTO channels (name, platform, enabled) VALUES (?, ?, 0)');
    $stmt->execute([$name, $platform]);
    json_response(['id' => (int)db()->lastInsertId(), 'status' => 'created', 'enabled' => false], 201);
} catch (Throwable $e) { server_error($e); }
