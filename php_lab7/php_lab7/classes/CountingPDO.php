<?php
declare(strict_types=1);

// Лічильник SQL-запитів (крок 3): рахує кожен виклик query() та execute()
final class QueryCounter
{
    public static int $count = 0;
}

class CountingStatement extends PDOStatement
{
    protected function __construct()
    {
    }

    public function execute(?array $params = null): bool
    {
        QueryCounter::$count++;
        return parent::execute($params);
    }
}

class CountingPDO extends PDO
{
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        QueryCounter::$count++;
        return $fetchMode === null
            ? parent::query($query)
            : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }
}
