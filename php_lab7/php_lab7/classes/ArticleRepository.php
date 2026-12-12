<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/cache.php';

/**
 * Робота з таблицею articles: вибірки (повільна N+1 і швидка), пошук за автором,
 * останні статті з кешем, створення та публікація з інвалідацією кешу.
 */
class ArticleRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    private static function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        if (isset($row['author_article_count'])) {
            $row['author_article_count'] = (int) $row['author_article_count'];
        }
        return $row;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, content, author, published_at FROM articles WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? self::normalize($row) : null;
    }

    // ПОВІЛЬНО (N+1): для кожної статті окремий запит кількості статей автора
    public function listAllSlow(): array
    {
        $rows = $this->pdo->query(
            'SELECT id, title, content, author, published_at
             FROM articles ORDER BY published_at DESC, id DESC'
        )->fetchAll();

        foreach ($rows as &$row) {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM articles WHERE author = :author');
            $stmt->execute(['author' => $row['author']]);
            $row['author_article_count'] = (int) $stmt->fetchColumn();
        }
        unset($row);

        return array_map([self::class, 'normalize'], $rows);
    }

    // ШВИДКО: один запит - підзапит з GROUP BY author + JOIN
    public function listAllFast(): array
    {
        $stmt = $this->pdo->query(
            'SELECT a.id, a.title, a.content, a.author, a.published_at, c.cnt AS author_article_count
             FROM articles a
             JOIN (SELECT author, COUNT(*) AS cnt FROM articles GROUP BY author) c
                  ON c.author = a.author
             ORDER BY a.published_at DESC, a.id DESC'
        );
        return array_map([self::class, 'normalize'], $stmt->fetchAll());
    }

    // Пошук за автором - використовує індекс idx_articles_author
    public function findByAuthor(string $author): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, content, author, published_at
             FROM articles WHERE author = :author
             ORDER BY published_at DESC, id DESC'
        );
        $stmt->execute(['author' => $author]);
        return array_map([self::class, 'normalize'], $stmt->fetchAll());
    }

    // Останні статті (без кешу)
    public function listRecent(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, content, author, published_at
             FROM articles ORDER BY published_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([self::class, 'normalize'], $stmt->fetchAll());
    }

    // Останні статті з файловим кешем (TTL = CACHE_TTL)
    public function listRecentCached(int $limit): array
    {
        $key = 'recent_' . $limit;
        $cached = cacheGet($key);
        if ($cached !== null) {
            return $cached;
        }
        $rows = $this->listRecent($limit);
        cacheSet($key, $rows);
        return $rows;
    }

    public function create(array $values): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO articles (title, content, author, published_at)
             VALUES (:title, :content, :author, NOW())'
        );
        $stmt->execute($values);
        clearArticlesCache(); // дані змінилися - скидаємо кеш
        return (int) $this->pdo->lastInsertId();
    }

    public function publish(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE articles SET published_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
        clearArticlesCache(); // змінився порядок "останніх" - скидаємо кеш
    }
}
