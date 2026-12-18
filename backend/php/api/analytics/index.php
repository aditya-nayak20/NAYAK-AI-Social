<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/bootstrap.php';
try {
    require_method('GET');
    require_local_request();
    $result = [];
    foreach (['channels','projects','agent_jobs'] as $table) $result[$table] = (int)db()->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    json_response(['counts' => $result, 'publishing_enabled' => false]);
} catch (Throwable $e) { server_error($e); }
