<?php

declare(strict_types=1);

namespace Kaktus\Content;

/**
 * Разделы контента: ключ => подпись. Порядок = порядок вкладок в админке.
 */
final class Sections
{
    public const LABELS = [
        'home' => 'Главная',
        'staff' => 'Персонал',
        'events' => 'Мероприятия',
        'pricing' => 'Тарифы',
        'contacts' => 'Контакты',
        'brand' => 'Логотип',
    ];

    public static function exists(string $section): bool
    {
        return isset(self::LABELS[$section]);
    }

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }
}
