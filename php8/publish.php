<?php
require __DIR__ . '/lib/bootstrap.php';
requirePost();
$id = positiveInt($_POST, 'id') ?? abort(400, 'Некоректний id.');
repo()->find($id) ?? abort(404, 'Статтю не знайдено.');
repo()->publish($id);
header('Location: index.php');
