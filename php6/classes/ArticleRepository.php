<?php
declare(strict_types=1);

/**
 * Робота з таблицею articles через PDO (лише підготовлені запити).
 */
class ArticleRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // id з БД приходить рядком - приводимо до int
    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        return $row;
    }

    // Усі статті (нові зверху)
    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, title, content, author, published_at
             FROM articles ORDER BY published_at DESC, id DESC'
        );
        return array_map([$this, 'normalize'], $stmt->fetchAll());
    }

    // Одна стаття або null, якщо не знайдено
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, content, author, published_at FROM articles WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->normalize($row) : null;
    }

    // Створює статтю і повертає її з БД
    public function create(string $title, string $content, string $author): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO articles (title, content, author, published_at)
             VALUES (:title, :content, :author, NOW())'
        );
        $stmt->execute(['title' => $title, 'content' => $content, 'author' => $author]);

        return $this->find((int) $this->pdo->lastInsertId());
    }

    // Публікація: published_at = NOW(). Повертає оновлену статтю або null, якщо id не існує
    public function publish(int $id): ?array
    {
        if ($this->find($id) === null) {
            return null;
        }
        $stmt = $this->pdo->prepare('UPDATE articles SET published_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $this->find($id);
    }
}
