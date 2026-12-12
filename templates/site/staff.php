<?php
/**
 * Персонал.
 *
 * @var array $staff
 * @var \Kaktus\View\Renderer $view
 */
$view->partial('site/partials/header');
?>

<main>
    <section class="container page-header">
        <div class="section-header">
            <span class="badge">Команда</span>
            <h1 class="section-header__title"><?= e($staff['title']) ?></h1>
            <p class="section-header__subtitle"><?= e($staff['subtitle']) ?></p>
        </div>
    </section>

    <section class="container section section--last">
        <div class="staff-grid">
            <?php foreach ($staff['members'] as $member): ?>
                <article class="staff-card">
                    <div class="staff-card__photo-wrap">
                        <img class="photo" src="<?= e($member['photo']) ?>"
                             alt="<?= e($member['name']) ?> — <?= e($member['position']) ?>"
                             loading="lazy" width="480" height="600">
                    </div>
                    <div class="staff-card__body">
                        <h2 class="staff-card__name"><?= e($member['name']) ?></h2>
                        <p class="staff-card__position"><?= e($member['position']) ?></p>
                        <?php if (($member['bio'] ?? '') !== ''): ?>
                            <p class="staff-card__bio"><?= e($member['bio']) ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php $view->partial('site/partials/footer'); ?>
