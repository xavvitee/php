<?php
// Рядок із запиту; масив (?q[]=1) або відсутнє значення -> ''
function str(array $src, string $key): string
{
    return is_string($src[$key] ?? null) ? trim($src[$key]) : '';
}
function positiveInt(array $src, string $key): ?int
{
    $v = str($src, $key);
    return ctype_digit($v) && (int) $v > 0 ? (int) $v : null;
}
// Повертає [значення, помилки]
function validateArticle(array $src): array
{
    $values = $errors = [];
    foreach (['title' => 255, 'content' => 16000, 'author' => 100] as $field => $max) {
        $values[$field] = str($src, $field);
        if ($values[$field] === '') $errors[$field] = 'Обов\'язкове поле';
        elseif (mb_strlen($values[$field]) > $max) $errors[$field] = "Не більше $max символів";
    }
    return [$values, $errors];
}
