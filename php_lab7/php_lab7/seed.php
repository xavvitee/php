<?php
declare(strict_types=1);

/**
 * Наповнення таблиці тестовими даними для навантажувального тесту.
 * Запуск:  php seed.php 2000   (за замовчуванням 2000 статей, 40 авторів)
 * Видалити тестові статті після замірів:
 *   DELETE FROM articles WHERE title LIKE 'Тестова стаття №%';
 */
$pdo = require __DIR__ . '/db.php';

$n = isset($argv[1]) ? max(1, (int) $argv[1]) : 2000;

$pdo->exec('CREATE TABLE IF NOT EXISTS articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  author VARCHAR(100) NOT NULL,
  published_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4');

$pdo->beginTransaction();
$stmt = $pdo->prepare(
    'INSERT INTO articles (title, content, author, published_at)
     VALUES (:t, :c, :a, DATE_SUB(NOW(), INTERVAL :d MINUTE))'
);
for ($i = 1; $i <= $n; $i++) {
    $stmt->execute([
        ':t' => "Тестова стаття №$i",
        ':c' => str_repeat("Текст тестової статті $i. ", 10),
        ':a' => 'Автор ' . (($i % 40) + 1),
        ':d' => $i,
    ]);
}
$pdo->commit();

echo "Додано $n статей.\n";
