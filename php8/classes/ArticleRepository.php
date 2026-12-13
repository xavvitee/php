<?php
// Усі SQL-запити тут; значення користувача - лише через параметри
class ArticleRepository
{
    public function __construct(private PDO $pdo) {}

    private function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    // Один запит замість N+1
    public function all(string $author = '', string $q = ''): array
    {
        $where = [];
        $params = [];
        if ($author !== '') { $where[] = 'a.author = :author'; $params['author'] = $author; }
        if ($q !== '') { $where[] = 'a.title LIKE :q'; $params['q'] = '%' . addcslashes($q, '%_\\') . '%'; }
        return $this->run(
            'SELECT a.*, c.cnt AS author_article_count FROM articles a
             JOIN (SELECT author, COUNT(*) AS cnt FROM articles GROUP BY author) c ON c.author = a.author '
            . ($where ? 'WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.published_at DESC, a.id DESC', $params)->fetchAll();
    }
    // N+1 лише для порівняння з практикуму №7
    public function allSlow(): array
    {
        $rows = $this->run('SELECT * FROM articles ORDER BY published_at DESC, id DESC')->fetchAll();
        foreach ($rows as &$r) {
            $r['author_article_count'] = $this->run('SELECT COUNT(*) FROM articles WHERE author = ?', [$r['author']])->fetchColumn();
        }
        return $rows;
    }
    public function recent(int $limit): array
    {
        $limit = max(1, min(100, $limit));
        return cached("recent_$limit", fn() => $this->run(
            "SELECT * FROM articles ORDER BY published_at DESC, id DESC LIMIT $limit")->fetchAll());
    }
    public function find(int $id): ?array
    {
        return $this->run('SELECT * FROM articles WHERE id = ?', [$id])->fetch() ?: null;
    }
    public function create(array $v): int
    {
        $this->run('INSERT INTO articles (title, content, author) VALUES (:title, :content, :author)', $v);
        clearCache();
        return (int) $this->pdo->lastInsertId();
    }
    public function update(int $id, array $v): void
    {
        $this->run('UPDATE articles SET title = :title, content = :content, author = :author WHERE id = :id', $v + ['id' => $id]);
        clearCache();
    }
    public function publish(int $id): void
    {
        $this->run('UPDATE articles SET published_at = NOW() WHERE id = ?', [$id]);
        clearCache();
    }
    public function delete(int $id): void
    {
        $this->run('DELETE FROM articles WHERE id = ?', [$id]);
        clearCache();
    }
}
