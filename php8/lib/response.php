<?php
function respond(int $status, array $body): void
{
    global $start;
    if ($start) {
        header(sprintf('X-Exec-Time-Ms: %.2f', (microtime(true) - $start) * 1000));
        header(sprintf('X-Peak-Memory-MB: %.2f', memory_get_peak_usage(true) / 1048576));
        header('X-SQL-Queries: ' . (class_exists('QueryCounter', false) ? QueryCounter::$count : 0));
    }
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}
function ok($data, int $status = 200): void
{
    respond($status, ['success' => true, 'data' => $data]);
}
function fail(int $status, string $error, array $fields = []): void
{
    respond($status, ['success' => false, 'error' => $error] + ($fields ? ['fields' => $fields] : []));
}
function abort(int $status, string $message): void
{
    http_response_code($status);
    exit(e($message) . ' <a href="index.php">На головну</a>');
}
