<?php
/**
 * Контакты.
 */

declare(strict_types=1);

use Kaktus\View\SiteRenderer;

require __DIR__ . '/src/bootstrap.php';

$site = SiteRenderer::create();
$contacts = $site->content()['contacts'];

$cards = [
    ['icon' => 'phone', 'label' => 'Телефон', 'value' => $contacts['phone'], 'href' => tel_href($contacts['phone'])],
    ['icon' => 'mail', 'label' => 'Почта', 'value' => $contacts['email'], 'href' => 'mailto:' . $contacts['email']],
    ['icon' => 'map-pin', 'label' => 'Адрес', 'value' => $contacts['address'], 'href' => null],
    ['icon' => 'clock', 'label' => 'Часы работы', 'value' => $contacts['hours'], 'href' => null],
];

$site->page('site/contacts', 'contacts', ['contacts' => $contacts, 'cards' => $cards]);
