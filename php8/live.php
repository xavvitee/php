<?php
require __DIR__ . '/lib/bootstrap.php';
$pageTitle = 'Живий пошук';
require 'partials/header.php';
?>
<input id="search" type="search" placeholder="Пошук за заголовком">
<form id="add" class="column">
    <input name="title" placeholder="Заголовок" required>
    <input name="author" placeholder="Автор" required>
    <textarea name="content" placeholder="Текст" required></textarea>
    <button>Опублікувати</button>
</form>
<p id="msg" class="error"></p>
<div id="results"></div>
<script src="script.js"></script>
<?php require 'partials/footer.php';
