<?php
declare(strict_types=1);

/**
 * Функції формування JSON-відповіді API.
 * Усі відповіді мають єдину структуру:
 *   успіх:   {"success": true,  "data": ...}
 *   помилка: {"success": false, "error": "...", "fields": {...}}  (fields - необов'язково)
 */

// Виставляє код статусу, виводить JSON і завершує виконання
function respond(int $status, array $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// Успішна відповідь
function ok(int $status, $data)
{
    respond($status, ['success' => true, 'data' => $data]);
}

// Відповідь з помилкою
function fail(int $status, string $error, array $fields = [])
{
    $payload = ['success' => false, 'error' => $error];
    if ($fields) {
        $payload['fields'] = $fields;
    }
    respond($status, $payload);
}
