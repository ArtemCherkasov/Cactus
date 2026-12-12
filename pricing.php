<?php
/**
 * Тарифы.
 */

declare(strict_types=1);

use Kaktus\View\SiteRenderer;

require __DIR__ . '/src/bootstrap.php';

$site = SiteRenderer::create();
$site->page('site/pricing', 'pricing', ['pricing' => $site->content()['pricing']]);
