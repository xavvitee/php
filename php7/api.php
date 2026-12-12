<?php
declare(strict_types=1);

// Практична №7: api.php з практикуму №6 + профілювання, усунення N+1, кеш.
// GET-список: impl=slow|fast, author=..., recent=N.
// Профілювання у заголовках: X-Exec-Time-Ms, X-Peak-Memory-MB, X-SQL-Queries.

header('Content-Type: application/json; charset=utf-8');

// Помилки PHP не повинні потрапляти у відповідь (HTML, шляхи до файлів)
ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/lib/profiler.php';
Profiler::start(); // крок 1: початок виміру

require_once __DIR__ . '/lib/response.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ArticleRepository.php';

// Будь-який необроблений виняток/помилка -> JSON 500 без технічних деталей
set_exception_handler(function (Throwable $e): void {
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    fail(500, 'Внутрішня помилка сервера');
});

// Обробники

function listArticles(ArticleRepository $repo, string $impl, ?string $author, ?int $recent): void
{
    if ($author !== null) {
        ok(200, $repo->findByAuthor($author));
    }
    if ($recent !== null) {
        ok(200, $impl === 'slow' ? $repo->listRecent($recent) : $repo->listRecentCached($recent));
    }
    ok(200, $impl === 'slow' ? $repo->listAllSlow() : $repo->listAllFast());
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
    $id = $repo->create($values);
    header('Location: api.php?resource=articles&id=' . $id);
    ok(201, $repo->find($id));
}

// Доменна дія: опублікувати статтю (published_at = NOW())
function publishArticle(ArticleRepository $repo, ?string $idRaw): void
{
    if ($idRaw === null) {
        fail(400, 'Для дії publish потрібен параметр id', ['id' => 'обов\'язковий параметр']);
    }
    $id = (int) $idRaw;
    if ($repo->find($id) === null) {
        fail(404, "Статтю з id={$id} не знайдено");
    }
    $repo->publish($id);
    ok(200, $repo->find($id));
}

// Маршрутизація

$method    = $_SERVER['REQUEST_METHOD'];
$resource  = queryParam('resource');
$idRaw     = queryParam('id');
$action    = queryParam('action');
$implRaw   = queryParam('impl');
$authorRaw = queryParam('author');
$recentRaw = queryParam('recent');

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
if ($idRaw !== null && (!ctype_digit($idRaw) || (int) $idRaw < 1)) {
    fail(400, 'Параметр «id» має бути додатним цілим числом', ['id' => 'очікується додатне ціле число']);
}

// impl: slow (N+1, без кешу - "до") або fast (за замовчуванням)
$impl = $implRaw ?? 'fast';
if (!in_array($impl, ['slow', 'fast'], true)) {
    fail(400, 'Параметр «impl» має бути slow або fast', ['impl' => 'підтримується: slow, fast']);
}

// recent: ціле від 1 до 100
$recent = null;
if ($recentRaw !== null) {
    if (!ctype_digit($recentRaw) || (int) $recentRaw < 1 || (int) $recentRaw > 100) {
        fail(400, 'Параметр «recent» має бути цілим числом від 1 до 100', ['recent' => 'очікується число 1-100']);
    }
    $recent = (int) $recentRaw;
}
$author = ($authorRaw !== null && $authorRaw !== '') ? $authorRaw : null;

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
            listArticles($repo, $impl, $author, $recent);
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
