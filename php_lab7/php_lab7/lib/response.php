<?php
declare(strict_types=1);

require_once __DIR__ . '/profiler.php';

// Єдиний формат відповіді: {"success": true, "data": ...} / {"success": false, "error": ..., "fields": ...}

function respond(int $status, array $payload)
{
    Profiler::sendHeaders();
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function ok(int $status, $data)
{
    respond($status, ['success' => true, 'data' => $data]);
}

function fail(int $status, string $error, array $fields = [])
{
    $payload = ['success' => false, 'error' => $error];
    if ($fields) {
        $payload['fields'] = $fields;
    }
    respond($status, $payload);
}
