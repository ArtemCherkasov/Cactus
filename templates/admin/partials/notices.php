<?php
/**
 * Уведомления админки: результат сохранения и замечания нормализации.
 *
 * @var bool $saved
 * @var bool $saveError
 * @var array $flash
 * @var bool $demoPassword
 */
?>
<?php if ($saved): ?>
    <p class="notice notice--success">Изменения сохранены.</p>
<?php elseif ($saveError): ?>
    <p class="notice notice--error">Не удалось сохранить. Проверьте права записи на файл content/site.json.</p>
<?php endif; ?>

<?php foreach ($flash as $message): ?>
    <p class="notice notice--warning"><?= e($message) ?></p>
<?php endforeach; ?>

<?php if ($demoPassword): ?>
    <p class="notice notice--warning">
        Используется пароль из кода (демо-режим). Задайте переменную окружения <code>ADMIN_PASSWORD</code>,
        чтобы вход шёл по вашему паролю.
    </p>
<?php endif; ?>
