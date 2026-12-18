<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
function json_response(array $data, int $status = 200): void { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_SLASHES); exit; }
