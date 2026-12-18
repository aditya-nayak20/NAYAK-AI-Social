<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/bootstrap.php';
require_method('GET');
require_local_request();
try {
    db()->query('SELECT 1');
    json_response(['app' => 'NAYAK AI Social', 'version' => '26.12.18', 'database' => 'connected', 'publishing_enabled' => false]);
} catch (Throwable $e) {
    json_response(['app' => 'NAYAK AI Social', 'database' => 'unavailable', 'publishing_enabled' => false], 503);
}
