<?php
declare(strict_types=1);

require_once __DIR__ . '/response.php';

// Повертає параметр запиту як рядок або null; масив (?id[]=1) -> 400
function queryParam(string $name): ?string
{
    if (!isset($_GET[$name])) {
        return null;
    }
    if (!is_string($_GET[$name])) {
        fail(400, "Параметр «{$name}» має бути рядком", [$name => 'очікується рядок']);
    }
    return $_GET[$name];
}

// Тіло POST: JSON (php://input) або звичайна форма ($_POST)
function readInput(): array
{
    $raw = trim((string) file_get_contents('php://input'));
    if ($raw === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        fail(400, 'Тіло запиту має бути коректним JSON-об\'єктом');
    }
    return $decoded;
}

// Валідація полів статті; повертає [значення, помилки]
function validateArticleInput(array $input): array
{
    $limits = ['title' => 255, 'content' => null, 'author' => 100];
    $labels = ['title' => 'заголовок', 'content' => 'текст', 'author' => 'автор'];
    $values = [];
    $errors = [];

    foreach ($limits as $field => $max) {
        $value = $input[$field] ?? null;
        if ($value === null) {
            $errors[$field] = "поле «{$labels[$field]}» обов'язкове";
        } elseif (!is_string($value)) {
            $errors[$field] = "поле «{$labels[$field]}» має бути рядком";
        } else {
            $value = trim($value);
            if ($value === '') {
                $errors[$field] = "поле «{$labels[$field]}» не може бути порожнім";
            } elseif ($max !== null && mb_strlen($value, 'UTF-8') > $max) {
                $errors[$field] = "поле «{$labels[$field]}» не може бути довшим за {$max} символів";
            } else {
                $values[$field] = $value;
            }
        }
    }
    return [$values, $errors];
}
