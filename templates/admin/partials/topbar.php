<?php
/**
 * Верхняя панель админки.
 *
 * @var bool $authed
 * @var string $csrf
 */
?>
<header class="admin-topbar">
    <div class="container admin-topbar__inner">
        <span class="admin-topbar__brand"><?= icon('sprout', 20) ?> Админ-панель «Кактус»</span>
        <?php if ($authed): ?>
            <div class="admin-topbar__actions">
                <a class="btn btn--small btn--outline" href="../index.php">На сайт</a>
                <form method="post">
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn btn--small btn--outline"><?= icon('logout', 14) ?> Выйти</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
