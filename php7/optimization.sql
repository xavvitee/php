USE practicum4;

-- ===== Крок 4: індекс на author =====

-- Щоб зняти базову лінію "до" - спершу видалити індекс
-- (помилка #1091 означає, що індексу ще немає - це нормально):
-- DROP INDEX idx_articles_author ON articles;

-- ДО індексу: type=ALL, rows ≈ кількість рядків у таблиці
EXPLAIN SELECT * FROM articles WHERE author = 'Автор 1';

CREATE INDEX idx_articles_author ON articles (author);

-- ПІСЛЯ індексу: type=ref, rows ≈ кількість статей цього автора
EXPLAIN SELECT * FROM articles WHERE author = 'Автор 1';

-- Необов'язково: прискорює сортування в listRecent()
-- CREATE INDEX idx_articles_published ON articles (published_at);
