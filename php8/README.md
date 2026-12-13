# Практична робота № 8. Безпека (варіант 3, Блог/CMS)


## Запуск
Імпортувати `schema.sql`, за потреби змінити `db.php`, відкрити `http://localhost/php8/index.php`.

## Звіт «до/після»
| Ціль | Перевірка | До | Після |
|---|---|---|---|
| SQLi, автор | `index.php?author=' OR '1'='1` | параметризовано | порожній список |
| XSS, `content` | `<script>alert(1)</script>` | екранувалось | `e()`, `textContent` |
| XSS, атрибут (№7) | автор `" onmouseover="alert(1)` | скрипт виконувався | `e()` з `ENT_QUOTES` |
| CSRF, `publish` | POST без токена, `demo/csrf_attack.html` | дія виконувалась | 403 |
| Видалення | `delete.php?id=1` | без токена | GET: 405, POST без токена: 403 |
| Масиви | `?author[]=1` | Fatal error | ігнорується (API: 400) |
| Помилки | зупинити MySQL | текст винятку | загальне повідомлення, `error_log` |

## Ключові виправлення
```php
$this->run('SELECT * FROM articles WHERE id = ?', [$id]);        // SQLi
echo e($r['content']);                                           // XSS
if (!csrfValid()) abort(403, 'Недійсний CSRF-токен.');           // CSRF
```
`confirm()` захищає лише від випадкового кліку, а від CSRF захищає токен.

## Обмеження
Авторизації немає: CSRF-токен не визначає, хто має право змінювати статті.
