<?php
/**
 * Форма редактирования раздела.
 *
 * @var string $section
 * @var string $formHtml
 * @var string $csrf
 */
?>
<form method="post" class="admin-form" data-admin-form enctype="multipart/form-data">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="section" value="<?= e($section) ?>">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <?= $formHtml ?>
    <div class="admin-form__footer">
        <button type="submit" class="btn btn--primary btn--lg"><?= icon('save', 16) ?> Сохранить</button>
    </div>
</form>
