# Практична робота № 6 — API блогу / CMS (варіант 3)

Простий API на PHP без фреймворків: єдина точка входу `api.php`, маршрутизація за параметрами `resource`, `action` та HTTP-методом, відповіді у форматі JSON з коректними кодами статусу.

## Структура

| Файл / папка | Призначення |
|--------------|-------------|
| `api.php` | єдина точка входу API |
| `db.php` | підключення до БД (PDO) |
| `schema.sql` | таблиця `articles` і тестові дані |
| `API.md` | опис контракту API |
| `index.html`, `script.js`, `style.css` | простий клієнт: список, пошук за заголовком, додавання, дія «Опублікувати зараз» |
| `classes/ArticleRepository.php` | клас роботи з таблицею `articles` (PDO, підготовлені запити) |
| `lib/response.php` | функції JSON-відповіді: `respond()`, `ok()`, `fail()` |
| `lib/functions.php` | допоміжні функції: `queryParam()`, `readInput()`, `validateArticleInput()` |
| `test_api.sh` | набір curl-запитів для ручної перевірки |
| `report.md` | звіт |

## Запуск

1. Імпортувати `schema.sql` у MySQL (створюється БД `practicum4`).
2. За потреби змінити логін/пароль у `db.php`.
3. Покласти проєкт у каталог вебсервера, наприклад `htdocs/lab6/`.
4. Відкрити:
   - API: `http://localhost/lab6/api.php?resource=articles`
   - клієнт: `http://localhost/lab6/index.html`

## Основні запити

```
GET  api.php?resource=articles
GET  api.php?resource=articles&id=1
POST api.php?resource=articles                        (JSON: title, content, author)
POST api.php?resource=articles&action=publish&id=1
```

Повний опис, формат відповідей і коди помилок — у [API.md](API.md).
