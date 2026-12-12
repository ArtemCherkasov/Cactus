<?php
/**
 * Главная страница.
 */

declare(strict_types=1);

use Kaktus\View\SiteRenderer;

require __DIR__ . '/src/bootstrap.php';

$site = SiteRenderer::create();
$content = $site->content();
$home = $content['home'];

// Режим работы берём из одного поля — «Часы работы» в разделе «Контакты»,
// чтобы на главной и в подвале всегда была одна и та же строка.
$stats = $home['stats'];
$stats[] = ['value' => $content['contacts']['hours'], 'label' => 'режим работы', 'wide' => true];

$site->page('site/home', 'index', ['home' => $home, 'stats' => $stats]);
