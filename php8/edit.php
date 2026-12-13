<?php
require_once __DIR__ . '/lib/bootstrap.php';
$isAdd ??= false;
$values = ['title' => '', 'content' => '', 'author' => ''];
$errors = [];
$id = null;
if (!$isAdd) {
    $id = positiveInt($_GET, 'id') ?? abort(400, 'Некоректний id.');
    $values = repo()->find($id) ?? abort(404, 'Статтю не знайдено.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    [$values, $errors] = validateArticle($_POST);
    if (!$errors) {
        $isAdd ? repo()->create($values) : repo()->update($id, $values);
        header('Location: index.php');
        exit;
    }
}
$pageTitle = $isAdd ? 'Нова стаття' : 'Редагування статті';
require 'partials/header.php';
?>
<form method="post" class="column">
    <?= csrfField() ?>
    <?php foreach (['title' => 'Заголовок', 'author' => 'Автор', 'content' => 'Текст'] as $f => $label): ?>
        <label><?= $label ?>
        <?php if ($f === 'content'): ?><textarea name="content" rows="8"><?= e($values[$f]) ?></textarea>
        <?php else: ?><input name="<?= $f ?>" value="<?= e($values[$f]) ?>"><?php endif ?>
        </label>
        <span class="error"><?= e($errors[$f] ?? '') ?></span>
    <?php endforeach ?>
    <button>Зберегти</button>
</form>
<?php require 'partials/footer.php';
