CREATE DATABASE IF NOT EXISTS practicum4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE practicum4;
CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    author VARCHAR(100) NOT NULL,
    published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_articles_author (author)
);
-- Якщо таблиця вже є без індексу:
-- CREATE INDEX idx_articles_author ON articles (author);
INSERT INTO articles (title, content, author) VALUES
('Фестиваль Women and the World у Лондоні', 'Кінофестиваль про жінок, їхні голоси та досвід у світі.', 'Аліса'),
('Катерина Садурська встановила світовий рекорд', 'Українка занурилася на 90 метрів.', 'Ангеліна');
