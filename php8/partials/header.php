<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrfToken()) ?>">
<title><?= e($pageTitle) ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav><a href="index.php">Статті</a> <a href="live.php">Живий пошук</a> <a href="add.php">Додати</a></nav>
<h1><?= e($pageTitle) ?></h1>
