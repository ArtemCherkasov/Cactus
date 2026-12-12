<?php
/**
 * Каркас админ-панели: панель, вкладки и форма раздела.
 *
 * @var \Kaktus\View\Renderer $view
 * @var array $sections
 * @var string $section
 * @var bool $authed
 * @var string $favicon
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Админ-панель — детский сад «Кактус»</title>
    <link rel="icon" href="../<?= e($favicon) ?>">
    <link rel="stylesheet" href="<?= e(asset('../assets/css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('../assets/css/admin.css')) ?>">
</head>
<body class="admin">
<?php $view->partial('admin/partials/topbar'); ?>

<main class="container admin-main">
    <?php if (!$authed): ?>
        <?php $view->partial('admin/login', ['error' => $error]); ?>
    <?php else: ?>
        <nav class="admin-tabs" aria-label="Разделы сайта">
            <?php foreach ($sections as $key => $label): ?>
                <a href="?section=<?= e($key) ?>" class="admin-tabs__link<?= $key === $section ? ' admin-tabs__link--active' : '' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php $view->partial('admin/partials/notices', [
            'saved' => $saved,
            'saveError' => $saveError,
            'flash' => $flash,
            'demoPassword' => $demoPassword,
        ]); ?>
        <?php $view->partial('admin/form', ['section' => $section, 'formHtml' => $formHtml]); ?>
    <?php endif; ?>
</main>

<script src="<?= e(asset('../assets/js/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('../assets/js/admin.js')) ?>" defer></script>
</body>
</html>
