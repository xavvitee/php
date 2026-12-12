# Практична робота № 7: Блог/CMS для статей (варіант 3)

## 1. Мета
Виміряти продуктивність API з практикуму №6 (час, пам'ять, кількість SQL-запитів, Apache Bench) і застосувати індекс, усунення N+1 та кешування.

## 2. Варіант 3
| Елемент | Реалізація |
|---|---|
| Ендпоінт | `api.php?resource=articles` |
| Індекс | `articles.author` (використовується у `findByAuthor()`) |
| N+1 | окремий запит кількості статей автора для кожної статті → один запит із `GROUP BY author` |
| Кеш | `listRecent($limit)`, файловий кеш, TTL 60 с, інвалідація після створення та `publish` |

## 3. Склад проєкту
| Файл | Призначення |
|---|---|
| `api.php` | точка входу, маршрутизація |
| `db.php` | підключення PDO (повертає `CountingPDO`) |
| `classes/CountingPDO.php` | PDO з лічильником SQL-запитів |
| `classes/ArticleRepository.php` | вибірки: N+1 / GROUP BY, пошук за автором, `listRecent` з кешем, створення, publish |
| `lib/cache.php` | файловий кеш із TTL, інвалідація |
| `lib/profiler.php` | час, пам'ять, кількість запитів → заголовки `X-...` та `error_log` |
| `lib/response.php` | єдиний формат відповіді `ok()` / `fail()` |
| `lib/functions.php` | читання параметрів і тіла запиту, валідація |
| `schema.sql`, `seed.php` | таблиця і тестові дані (`php seed.php 2000`) |
| `optimization.sql` | індекс і `EXPLAIN` до/після |
| `bench.bat` | автоматичні заміри (`bench.bat before` / `bench.bat after`) |
| `index.html`, `script.js`, `style.css` | сторінка сайту |
| `API.md` | опис контракту API |
| `results/` | вивід замірів |

## 4. Хід роботи
1. **Підготовка:** `php seed.php 2000`; видалити індекс (`DROP INDEX idx_articles_author ON articles;`).
2. **«До» (кроки 1–3):** `bench.bat before` (або вручну `curl.exe` та `ab -n 200 -c 20` з `&impl=slow`); `EXPLAIN` з `optimization.sql`.
3. **Індекс (крок 4):** `CREATE INDEX idx_articles_author ON articles (author);` і повторний `EXPLAIN`.
4. **Усунення N+1 та кеш (кроки 5–6):** реалізовано в `ArticleRepository` (`listAllFast`, `listRecentCached`).
5. **«Після» (крок 7):** `bench.bat after`.

## 5. Результати (≈2012 статей, `ab -n 200 -c 20`)
| Показник | До | Після |
|---|---|---|
| Час виконання одного виклику, мс | ≈970 | ≈34 |
| Пікова пам'ять, МБ | 10–16 | 10–16 |
| SQL-запитів на виклик | 2013 | 1 |
| Requests per second | 6.45 | 63.63 |
| Time per request (mean), мс | 3100.6 | 314.3 |
| Failed requests | 0 | 0 |
| `EXPLAIN` по `author`: type / rows | ALL / 1916 | ref / 50 |
| `recent=5`: Requests per second | 724.60 (без кешу) | 636.48 (з кешем) |

Повний вивід — `results/before.txt`, `results/after.txt`, `results/summary.txt`.

**Пояснення:** кількість SQL-запитів зменшилась з 2013 до 1, а пропускна здатність списку зросла приблизно вдесятеро: до оптимізації для кожної статті виконувався окремий `COUNT(*)` без індексу (повне сканування), тепер кількості рахуються одним запитом із `GROUP BY`, а пошук за автором іде по індексу. Для `recent=5` кеш у цьому тесті приросту не дав: запит на 5 рядків і так виконується за кілька мілісекунд, і витрати на читання файлу та декодування JSON зіставні з ним; кеш має сенс для важчих запитів.

