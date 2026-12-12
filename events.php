<?php
/**
 * Мероприятия.
 */

declare(strict_types=1);

use Kaktus\View\SiteRenderer;

require __DIR__ . '/src/bootstrap.php';

$site = SiteRenderer::create();
$site->page('site/events', 'events', ['events' => $site->content()['events']]);
