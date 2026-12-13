<?php
declare(strict_types=1);

ini_set('display_errors', '0'); // деталі помилок - тільки в лог
ini_set('log_errors', '1');
error_reporting(E_ALL);

foreach (['functions', 'response', 'validation', 'csrf', 'cache'] as $f) require_once __DIR__ . "/$f.php";
require_once __DIR__ . '/../classes/ArticleRepository.php';

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (defined('API')) fail(500, 'Внутрішня помилка сервера');
    abort(500, 'Внутрішня помилка сервера');
});

if (!defined('API')) csrfToken(); // сесія стартує до виводу HTML

function repo(): ArticleRepository
{
    static $repo;
    return $repo ??= new ArticleRepository(require __DIR__ . '/../db.php');
}
