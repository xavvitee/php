<?php
declare(strict_types=1);

/*
 * API блогу/CMS. Єдина точка входу.
 *
 * КОНТРАКТ (докладно - у файлі API.md):
 *   GET  api.php?resource=articles                     -> 200, список статей
 *   GET  api.php?resource=articles&id=N                -> 200, одна стаття | 404
 *   POST api.php?resource=articles                     -> 201, створена стаття | 400
 *   POST api.php?resource=articles&action=publish&id=N -> 200, стаття з published_at = NOW() | 400 | 404
 *   Інші методи -> 405; невідомий ресурс -> 404; некоректні параметри -> 400.
 *
 * Формат відповіді:
 *   успіх:   {"success": true,  "data": ...}
 *   помилка: {"success": false, "error": "...", "fields": {...}}  (fields - необов'язково)
 */

header('Content-Type: application/json; charset=utf-8');

// Помилки PHP не повинні потрапляти у відповідь (HTML, шляхи до файлів)
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/lib/response.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ArticleRepository.php';

// Будь-який необроблений виняток/помилка -> JSON 500 без технічних деталей
set_exception_handler(function (Throwable $e): void {
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    fail(500, 'Внутрішня помилка сервера');
});

// ---------- Обробники ----------

function listArticles(ArticleRepository $repo): void
{
    ok(200, $repo->findAll());
}

function getArticle(ArticleRepository $repo, int $id): void
{
    $article = $repo->find($id);
    if ($article === null) {
        fail(404, "Статтю з id={$id} не знайдено");
    }
    ok(200, $article);
}

function createArticle(ArticleRepository $repo): void
{
    [$values, $errors] = validateArticleInput(readInput());
    if ($errors) {
        fail(400, 'Некоректні дані', $errors);
    }

    $article = $repo->create($values['title'], $values['content'], $values['author']);
    header('Location: api.php?resource=articles&id=' . $article['id']);
    ok(201, $article);
}

// Доменна дія: опублікувати статтю (published_at = NOW())
function publishArticle(ArticleRepository $repo, ?string $idRaw): void
{
    if ($idRaw === null) {
        fail(400, 'Для дії publish потрібен параметр id', ['id' => 'обов\'язковий параметр']);
    }
    $id = (int) $idRaw;

    $article = $repo->publish($id);
    if ($article === null) {
        fail(404, "Статтю з id={$id} не знайдено");
    }
    ok(200, $article);
}

// ---------- Маршрутизація ----------

$method   = $_SERVER['REQUEST_METHOD'];
$resource = queryParam('resource');
$idRaw    = queryParam('id');
$action   = queryParam('action');

if ($resource === null || $resource === '') {
    fail(400, 'Не вказано параметр «resource»', ['resource' => 'обов\'язковий параметр']);
}
if ($resource !== 'articles') {
    fail(404, 'Невідомий ресурс: ' . mb_substr($resource, 0, 50, 'UTF-8'));
}

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    fail(405, "Метод {$method} не підтримується для ресурсу articles");
}

// id, якщо переданий, має бути додатним цілим
if ($idRaw !== null && (!ctype_digit($idRaw) || (int) $idRaw < 1)) {
    fail(400, 'Параметр «id» має бути додатним цілим числом', ['id' => 'очікується додатне ціле число']);
}

// Підключення до БД - лише тут і в try: виняток не виводить шляхи/паролі
try {
    $pdo = require __DIR__ . '/db.php';
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    fail(503, 'Сервіс тимчасово недоступний');
}

$repo = new ArticleRepository($pdo);

try {
    if ($method === 'GET') {
        if ($idRaw === null) {
            listArticles($repo);
        } else {
            getArticle($repo, (int) $idRaw);
        }
    } else { // POST
        if ($action === null) {
            createArticle($repo);
        } elseif ($action === 'publish') {
            publishArticle($repo, $idRaw);
        } else {
            fail(400, 'Невідома дія: ' . mb_substr($action, 0, 50, 'UTF-8'), ['action' => 'підтримується: publish']);
        }
    }
} catch (PDOException $e) {
    error_log('DB error: ' . $e->getMessage());
    fail(500, 'Помилка бази даних');
}
