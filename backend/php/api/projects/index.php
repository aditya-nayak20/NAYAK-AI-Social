<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        require_local_request();
        json_response(['projects' => db()->query('SELECT id, channel_id, title, status, created_at FROM projects ORDER BY id DESC LIMIT 100')->fetchAll()]);
    }
    require_method('POST');
    require_write_token();
    $data = request_json();
    $title = trim((string)($data['title'] ?? ''));
    $channel = isset($data['channel_id']) && $data['channel_id'] !== '' ? filter_var($data['channel_id'], FILTER_VALIDATE_INT) : null;
    if ($title === '' || strlen($title) > 255 || ($channel !== null && $channel < 1)) json_response(['error' => 'Invalid project'], 422);
    $stmt = db()->prepare('INSERT INTO projects (channel_id, title, status) VALUES (?, ?, ?)');
    $stmt->execute([$channel, $title, 'draft']);
    json_response(['id' => (int)db()->lastInsertId(), 'status' => 'draft'], 201);
} catch (Throwable $e) { server_error($e); }
