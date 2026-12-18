<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        require_local_request();
        $stmt = db()->query("SELECT j.id, j.project_id, p.title, j.platform, j.status, DATE_FORMAT(j.scheduled_at, '%Y-%m-%dT%H:%i:%sZ') AS scheduled_at_utc, j.created_at FROM publishing_jobs j INNER JOIN projects p ON p.id=j.project_id ORDER BY j.scheduled_at ASC, j.id DESC LIMIT 200");
        json_response(['jobs' => $stmt->fetchAll(), 'auto_publishing_enabled' => false]);
    }
    require_method('POST');
    require_write_token();
    $body = request_json();
    $projectId = filter_var($body['project_id'] ?? null, FILTER_VALIDATE_INT);
    $platform = (string)($body['platform'] ?? '');
    $scheduled = (string)($body['scheduled_at_utc'] ?? '');
    if (!$projectId || $projectId < 1 || !in_array($platform, ['youtube', 'facebook', 'instagram'], true)) {
        json_response(['error' => 'Invalid project or platform'], 422);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $scheduled, new DateTimeZone('UTC'));
    if (!$date || $date->format('Y-m-d\TH:i:s\Z') !== $scheduled) {
        json_response(['error' => 'Use UTC timestamp YYYY-MM-DDTHH:MM:SSZ'], 422);
    }
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    if ($date <= $now || $date > $now->modify('+365 days')) {
        json_response(['error' => 'Choose a future time within 365 days'], 422);
    }
    $stmt = db()->prepare('SELECT c.platform FROM projects p LEFT JOIN channels c ON c.id=p.channel_id WHERE p.id=?');
    $stmt->execute([$projectId]);
    $record = $stmt->fetch();
    if (!$record) json_response(['error' => 'Project not found'], 404);
    if ($record['platform'] !== $platform) {
        json_response(['error' => 'Project must be assigned to a channel on the selected platform'], 422);
    }
    $stmt = db()->prepare("INSERT INTO publishing_jobs (project_id, platform, status, scheduled_at) VALUES (?, ?, 'pending_review', ?)");
    $stmt->execute([$projectId, $platform, $date->format('Y-m-d H:i:s')]);
    json_response(['id' => (int)db()->lastInsertId(), 'status' => 'pending_review', 'auto_publishing_enabled' => false], 201);
} catch (Throwable $e) { server_error($e); }
