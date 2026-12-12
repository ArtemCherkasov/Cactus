<?php
/**
 * Мероприятия.
 *
 * @var array $events
 * @var \Kaktus\View\Renderer $view
 */
$view->partial('site/partials/header');
?>

<main>
    <section class="container page-header">
        <div class="section-header">
            <span class="badge">Наша жизнь</span>
            <h1 class="section-header__title"><?= e($events['title']) ?></h1>
            <p class="section-header__subtitle"><?= e($events['subtitle']) ?></p>
        </div>
    </section>

    <section class="container section section--last">
        <div class="events-list">
            <?php foreach ($events['items'] as $event): ?>
                <article class="event-card">
                    <div class="event-card__photo-wrap">
                        <img class="photo" src="<?= e($event['photo']) ?>" alt="<?= e($event['title']) ?>"
                             loading="lazy" width="560" height="350">
                    </div>
                    <div class="event-card__body">
                        <span class="event-card__date">
                            <?= icon('calendar', 14) ?>
                            <?= e($event['date']) ?>
                        </span>
                        <h2 class="event-card__title"><?= e($event['title']) ?></h2>
                        <p class="event-card__description"><?= e($event['description']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php $view->partial('site/partials/footer'); ?>
