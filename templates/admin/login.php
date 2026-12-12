<?php
/**
 * Форма входа.
 *
 * @var string $error
 * @var string $csrf
 */
?>
<div class="login-card">
    <h1 class="login-card__title">Вход</h1>
    <p class="login-card__hint">Введите пароль администратора сайта.</p>
    <?php if ($error !== ''): ?>
        <p class="notice notice--error"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" class="login-card__form">
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input class="field__input" type="password" name="password" placeholder="Пароль" required autofocus autocomplete="current-password">
        <button type="submit" class="btn btn--primary">Войти</button>
    </form>
</div>
