<?php
require __DIR__ . '/lib/bootstrap.php';
$author = str($_GET, 'author');
$rows = repo()->all($author);
$recent = repo()->recent(3);
$pageTitle = 'Статті';
require 'partials/header.php';
?>
<form method="get"><input name="author" placeholder="Автор" value="<?= e($author) ?>"><button>Знайти</button></form>
<h2>Останні</h2>
<ol><?php foreach ($recent as $r): ?><li><?= e($r['title']) ?></li><?php endforeach ?></ol>
<h2>Список</h2>
<?php if (!$rows): ?><p>Нічого не знайдено.</p><?php endif ?>
<?php foreach ($rows as $r): ?>
<article>
    <h3><?= e($r['title']) ?></h3>
    <small><?= e($r['author']) ?> (статей: <?= (int) $r['author_article_count'] ?>), <?= e(formatDate($r['published_at'])) ?></small>
    <p><?= nl2br(e($r['content'])) ?></p>
    <a href="edit.php?id=<?= (int) $r['id'] ?>">Редагувати</a>
    <form method="post" action="publish.php"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button>Опублікувати</button></form>
    <form method="post" action="delete.php" onsubmit="return confirm('Видалити статтю?')"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="danger">Видалити</button></form>
</article>
<?php endforeach; require 'partials/footer.php';
