<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/CountingPDO.php';

// Як і в практикумі №6: повертає об'єкт PDO; підключення робить api.php усередині try
$dsn = 'mysql:host=localhost;dbname=practicum4;charset=utf8mb4';

return new CountingPDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_STATEMENT_CLASS    => ['CountingStatement'],
]);
