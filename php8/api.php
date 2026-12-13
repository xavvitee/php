<?php
define('API', true);
$start = microtime(true);
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/lib/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$resource = str($_GET, 'resource');
if ($resource === 'csrf' && $method === 'GET') ok(['token' => csrfToken()]);
if ($resource === '') fail(400, 'Не вказано параметр «resource»');
if ($resource !== 'articles') fail(404, 'Невідомий ресурс');
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    fail(405, 'Метод не підтримується');
}
if ($method === 'POST' && !csrfValid()) fail(403, 'Недійсний CSRF-токен');
foreach ($_GET as $name => $value) {
    if (!is_string($value)) fail(400, 'Параметри мають бути рядками', [$name => 'очікується рядок']);
}
$id = positiveInt($_GET, 'id');
if (isset($_GET['id']) && $id === null) fail(400, 'id має бути додатним цілим числом');

if ($method === 'GET') {
    if ($id !== null) ok(repo()->find($id) ?? fail(404, 'Статтю не знайдено'));
    if (isset($_GET['recent'])) ok(repo()->recent(positiveInt($_GET, 'recent') ?? fail(400, 'Некоректний recent')));
    if (str($_GET, 'impl') === 'slow') ok(repo()->allSlow());
    ok(repo()->all(str($_GET, 'author'), str($_GET, 'q')));
}

$action = str($_GET, 'action');
if ($action === 'publish') {
    if ($id === null) fail(400, 'Потрібен параметр id');
    repo()->find($id) ?? fail(404, 'Статтю не знайдено');
    repo()->publish($id);
    ok(repo()->find($id));
}
if ($action !== '') fail(400, 'Невідома дія');
$raw = (string) file_get_contents('php://input');
$input = $_POST ?: json_decode($raw, true);
if (!is_array($input)) fail(400, 'Некоректний JSON');
[$values, $errors] = validateArticle($input);
if ($errors) fail(400, 'Некоректні дані', $errors);
ok(repo()->find(repo()->create($values)), 201);
