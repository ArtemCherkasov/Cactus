<?php
/**
 * Контакты.
 *
 * @var array $contacts
 * @var array $cards
 * @var \Kaktus\View\Renderer $view
 */
$view->partial('site/partials/header');
?>

<main>
    <section class="container page-header">
        <div class="section-header">
            <span class="badge">Контакты</span>
            <h1 class="section-header__title">Мы рядом</h1>
            <p class="section-header__subtitle">
                Позвоните, напишите или приходите на экскурсию — всегда рады гостям
            </p>
        </div>
    </section>

    <section class="container section section--last">
        <div class="contacts-grid">
            <?php foreach ($cards as $card): ?>
                <?php if ($card['href'] !== null): ?>
                    <a href="<?= e($card['href']) ?>" class="contact-card contact-card--link">
                <?php else: ?>
                    <div class="contact-card">
                <?php endif; ?>
                    <span class="contact-card__icon"><?= icon($card['icon'], 20) ?></span>
                    <span class="contact-card__label"><?= e($card['label']) ?></span>
                    <span class="contact-card__value"><?= e($card['value']) ?></span>
                <?php if ($card['href'] !== null): ?></a><?php else: ?></div><?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="contacts-note">
            <h2 class="contacts-note__title">Как нас найти</h2>
            <p class="contacts-note__text"><?= e($contacts['note']) ?></p>
        </div>
    </section>
</main>

<?php $view->partial('site/partials/footer'); ?>
