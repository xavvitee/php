<?php
final class QueryCounter { public static int $count = 0; }
class CountingStatement extends PDOStatement
{
    protected function __construct() {}
    public function execute(?array $params = null): bool
    {
        QueryCounter::$count++;
        return parent::execute($params);
    }
}
return new PDO('mysql:host=localhost;dbname=practicum4;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_STATEMENT_CLASS => ['CountingStatement'],
]);
