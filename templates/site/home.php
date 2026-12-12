<?php
/**
 * Главная страница.
 *
 * @var array $home
 * @var array $stats
 * @var array $contacts
 * @var \Kaktus\View\Renderer $view
 */
$view->partial('site/partials/header');
?>

<main>
    <!-- Hero -->
    <section class="hero">
        <div class="hero__glow hero__glow--right" aria-hidden="true"></div>
        <div class="hero__glow hero__glow--left" aria-hidden="true"></div>
        <div class="container hero__grid">
            <div>
                <span class="badge">
                    <?= icon('sparkles', 14) ?>
                    <?= e($home['heroBadge']) ?>
                </span>
                <h1 class="hero__title"><?= e($home['heroTitle']) ?></h1>
                <p class="hero__subtitle"><?= e($home['heroSubtitle']) ?></p>
                <div class="hero__cta">
                    <a href="contacts.php" class="btn btn--primary btn--lg">
                        <?= e($home['heroPrimaryCta']) ?>
                        <?= icon('arrow-right', 16) ?>
                    </a>
                    <a href="pricing.php" class="btn btn--outline btn--lg"><?= e($home['heroSecondaryCta']) ?></a>
                </div>
                <dl class="hero__stats">
                    <?php foreach ($stats as $stat): ?>
                        <div class="hero__stat<?= !empty($stat['wide']) ? ' hero__stat--wide' : '' ?>">
                            <dd class="hero__stat-value<?= !empty($stat['wide']) ? ' hero__stat-value--hours' : '' ?>"><?= e($stat['value']) ?></dd>
                            <dd class="hero__stat-label"><?= e($stat['label']) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>

            <div class="hero__media">
                <div class="hero__photo-frame">
                    <img class="photo photo--hero" src="assets/images/hero.webp"
                         alt="Дети играют в тёплом зале детского сада" width="800" height="600">
                </div>
                <div class="hero__floating-card">
                    <span class="hero__floating-icon"><?= icon('sprout', 20) ?></span>
                    <span class="hero__floating-text">
                        <span class="hero__floating-title">Тёплая атмосфера</span>
                        <span class="hero__floating-subtitle">группы до 12 детей</span>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- О нас и преимущества -->
    <section class="container section">
        <div class="about-grid">
            <div>
                <div class="section-header section-header--left">
                    <span class="badge">О нас</span>
                    <h2 class="section-header__title"><?= e($home['aboutTitle']) ?></h2>
                </div>
                <div class="about-grid__text">
                    <?php foreach ($home['aboutParagraphs'] as $paragraph): ?>
                        <p><?= e($paragraph) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
            <ul class="features-grid">
                <?php foreach ($home['features'] as $feature): ?>
                    <li class="feature-card">
                        <span class="feature-card__icon"><?= icon($feature['icon'], 20) ?></span>
                        <h3 class="feature-card__title"><?= e($feature['title']) ?></h3>
                        <p class="feature-card__text"><?= e($feature['text']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <!-- Галерея -->
    <section class="container section section--last">
        <div class="section-header">
            <span class="badge">Фотографии</span>
            <h2 class="section-header__title"><?= e($home['galleryTitle']) ?></h2>
        </div>
        <div class="gallery-grid">
            <?php foreach ($home['gallery'] as $photo): ?>
                <?php if (($photo['type'] ?? 'image') === 'video'): ?>
                    <?php $poster = (string)($photo['poster'] ?? ''); ?>
                    <figure class="gallery-grid__item gallery-grid__item--video">
                        <button type="button" class="video-tile js-video-open"
                                data-video="<?= e($photo['src']) ?>"
                                data-poster="<?= e($poster) ?>"
                                data-title="<?= e($photo['alt']) ?>"
                                aria-label="Смотреть видео: <?= e($photo['alt']) ?>">
                            <?php if ($poster !== ''): ?>
                                <img class="video-tile__poster" src="<?= e($poster) ?>" alt="" loading="lazy">
                            <?php endif; ?>
                            <span class="video-tile__overlay"></span>
                            <span class="video-tile__icon"><?= icon('play', 28) ?></span>
                            <span class="video-tile__label"><?= e($photo['alt']) ?></span>
                        </button>
                    </figure>
                <?php else: ?>
                    <figure class="gallery-grid__item">
                        <img class="photo" src="<?= e($photo['src']) ?>" alt="<?= e($photo['alt']) ?>"
                             loading="lazy" width="640" height="480">
                    </figure>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- CTA -->
    <section class="container section--last">
        <div class="cta-band">
            <div class="cta-band__orb cta-band__orb--left" aria-hidden="true"></div>
            <div class="cta-band__orb cta-band__orb--right" aria-hidden="true"></div>
            <h2 class="cta-band__title">Приходите знакомиться!</h2>
            <p class="cta-band__text">
                Покажем группы, познакомим с воспитателями и угостим чаем. Экскурсия занимает около часа.
            </p>
            <div class="cta-band__actions">
                <a href="<?= e(tel_href($contacts['phone'])) ?>" class="btn btn--white">
                    <?= icon('phone', 16) ?>
                    <?= e($contacts['phone']) ?>
                </a>
                <a href="contacts.php" class="btn btn--ghost-white">Все контакты</a>
            </div>
        </div>
    </section>
</main>

<div class="video-modal" id="video-modal" hidden>
    <div class="video-modal__backdrop js-video-close"></div>
    <div class="video-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="video-modal-caption">
        <button type="button" class="video-modal__close js-video-close" aria-label="Закрыть видео">
            <?= icon('x', 20) ?>
        </button>
        <video class="video-modal__player" id="video-modal-player" controls playsinline preload="metadata"></video>
        <p class="video-modal__caption" id="video-modal-caption"></p>
    </div>
</div>

<?php $view->partial('site/partials/footer'); ?>
