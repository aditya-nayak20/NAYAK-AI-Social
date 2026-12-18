<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
    require_method('GET');
    require_local_request();
    json_response(['jobs' => db()->query('SELECT id, project_id, agent, status, attempts, created_at FROM agent_jobs ORDER BY id DESC LIMIT 100')->fetchAll()]);
} catch (Throwable $e) { server_error($e); }
