<?php

declare(strict_types=1);

namespace Kaktus\View;

/**
 * Пункты основного меню и подвала.
 */
final class Navigation
{
    public static function links(): array
    {
        return [
            ['href' => 'index.php', 'label' => 'Главная'],
            ['href' => 'staff.php', 'label' => 'Персонал'],
            ['href' => 'events.php', 'label' => 'Мероприятия'],
            ['href' => 'pricing.php', 'label' => 'Тарифы'],
            ['href' => 'contacts.php', 'label' => 'Контакты'],
        ];
    }
}
