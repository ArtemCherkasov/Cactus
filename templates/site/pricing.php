<?php
/**
 * Тарифы.
 *
 * @var array $pricing
 * @var \Kaktus\View\Renderer $view
 */
$view->partial('site/partials/header');
?>

<main>
    <section class="container page-header">
        <div class="section-header">
            <span class="badge">Стоимость</span>
            <h1 class="section-header__title"><?= e($pricing['title']) ?></h1>
            <p class="section-header__subtitle"><?= e($pricing['subtitle']) ?></p>
        </div>
    </section>

    <section class="container section section--last">
        <div class="pricing-grid">
            <?php foreach ($pricing['plans'] as $plan): ?>
                <article class="pricing-card<?= !empty($plan['highlight']) ? ' pricing-card--highlight' : '' ?>">
                    <?php if (!empty($plan['highlight'])): ?>
                        <span class="pricing-card__badge">Выбор родителей</span>
                    <?php endif; ?>
                    <h2 class="pricing-card__name"><?= e($plan['name']) ?><?php if (($plan['tag'] ?? '') !== ''): ?><span class="pricing-card__tag"><?= e($plan['tag']) ?></span><?php endif; ?></h2>
                    <p class="pricing-card__description"><?= e($plan['description']) ?></p>
                    <p class="pricing-card__price">
                        <span class="pricing-card__amount"><?= e($plan['price']) ?></span>
                        <span class="pricing-card__period"><?= e($plan['period']) ?></span>
                    </p>
                    <ul class="pricing-card__features">
                        <?php foreach ($plan['features'] as $feature): ?>
                            <li class="pricing-card__feature">
                                <span class="pricing-card__check"><?= icon('check', 16) ?></span>
                                <?= e($feature) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="contacts.php"
                       class="btn btn--lg pricing-card__cta<?= !empty($plan['highlight']) ? ' btn--primary' : ' btn--outline' ?>">
                        Записаться
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (($pricing['note'] ?? '') !== ''): ?>
            <p class="pricing-note">
                <span class="pricing-note__icon"><?= icon('info', 16) ?></span>
                <?= e($pricing['note']) ?>
            </p>
        <?php endif; ?>
    </section>
</main>

<?php $view->partial('site/partials/footer'); ?>
