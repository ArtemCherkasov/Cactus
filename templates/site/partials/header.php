<?php
/**
 * Шапка сайта.
 *
 * @var array $contacts
 * @var \Kaktus\View\Brand $brand
 * @var array $nav
 * @var string $active
 */
$phoneHref = tel_href($contacts['phone'] ?? '');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Детский сад «Кактус»</title>
    <meta name="description" content="Частный детский сад «Кактус» — тёплые воспитатели, домашняя кухня и развивающие занятия для детей 2–6 лет.">
    <link rel="icon" href="<?= e($brand->hasLogo() ? $brand->logo() : 'assets/images/logo.webp') ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container site-header__inner">
        <a href="index.php" class="brand">
            <span class="brand__mark<?= $brand->hasLogo() ? ' brand__mark--logo' : '' ?>"><?= $brand->mark(24) ?></span>
            <span class="brand__text">
                <span class="brand__name">Кактус</span>
                <span class="brand__tagline">частный детский сад</span>
            </span>
        </a>

        <nav class="main-nav" aria-label="Основная навигация">
            <?php foreach ($nav as $link): ?>
                <?php $isActive = $link['href'] === $active . '.php'; ?>
                <a href="<?= e($link['href']) ?>"
                   class="main-nav__link<?= $isActive ? ' main-nav__link--active' : '' ?>"><?= e($link['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="site-header__actions">
            <a href="<?= e($phoneHref) ?>" class="header-phone">
                <?= icon('phone', 16) ?>
                <span><?= e($contacts['phone'] ?? '') ?></span>
            </a>
            <button type="button" class="burger js-menu-toggle" aria-expanded="false"
                    aria-controls="mobile-nav" aria-label="Открыть меню">
                <span class="burger__icon burger__icon--open"><?= icon('menu', 20) ?></span>
                <span class="burger__icon burger__icon--close"><?= icon('x', 20) ?></span>
            </button>
        </div>
    </div>

    <div class="mobile-nav" id="mobile-nav" hidden>
        <nav class="container mobile-nav__list" aria-label="Мобильная навигация">
            <?php foreach ($nav as $link): ?>
                <a href="<?= e($link['href']) ?>"
                   class="mobile-nav__link<?= $link['href'] === $active . '.php' ? ' mobile-nav__link--active' : '' ?>"><?= e($link['label']) ?></a>
            <?php endforeach; ?>
            <a href="<?= e($phoneHref) ?>" class="btn btn--primary mobile-nav__phone">
                <?= icon('phone', 16) ?>
                <span><?= e($contacts['phone'] ?? '') ?></span>
            </a>
        </nav>
    </div>
</header>
