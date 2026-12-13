<?php
function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
    }
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}
function csrfValid(): bool
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    return is_string($sent) && hash_equals(csrfToken(), $sent);
}
// Для дій, що змінюють дані: лише POST з токеном
function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        abort(405, 'Дозволено лише POST.');
    }
    if (!csrfValid()) abort(403, 'Недійсний CSRF-токен.');
}
