<?php

declare(strict_types=1);

namespace Kaktus\Admin;

/**
 * Формы разделов админки: набор полей для каждого раздела контента.
 */
final class SectionForms
{
    public static function for(string $section, array $content): string
    {
        switch ($section) {
            case 'home':
                return self::home($content);
            case 'staff':
                return self::staff($content);
            case 'events':
                return self::events($content);
            case 'pricing':
                return self::pricing($content);
            case 'contacts':
                return self::contacts($content);
            case 'brand':
                return self::brand($content);
            default:
                return '';
        }
    }

    public static function home(array $c): string
    {
        $h = $c['home'];
        return Fields::text('Плашка над заголовком', 'content[home][heroBadge]', $h['heroBadge'])
            . Fields::textarea('Главный заголовок', 'content[home][heroTitle]', $h['heroTitle'], 2)
            . Fields::textarea('Подзаголовок', 'content[home][heroSubtitle]', $h['heroSubtitle'], 3)
            . Fields::text('Кнопка 1 — текст', 'content[home][heroPrimaryCta]', $h['heroPrimaryCta'])
            . Fields::text('Кнопка 2 — текст', 'content[home][heroSecondaryCta]', $h['heroSecondaryCta'])
            . Fields::text('Заголовок блока «О нас»', 'content[home][aboutTitle]', $h['aboutTitle'])
            . Fields::textarea(
                'Текст «О нас» (один абзац — одна строка)',
                'content[home][aboutParagraphs]',
                implode("\n", $h['aboutParagraphs']),
                5
            )
            . Fields::text('Заголовок галереи', 'content[home][galleryTitle]', $h['galleryTitle'])
            . Fields::block('Цифры', Fields::rows($h['stats'], [Fields::class, 'statRow']), Fields::statRow([]), 'Добавить цифру')
            . '<p class="field__hint field--full">Режим работы на главной не редактируется здесь: он берётся из поля «Часы работы» в разделе «Контакты».</p>'
            . Fields::block('Преимущества', Fields::rows($h['features'], [Fields::class, 'featureRow']), Fields::featureRow([]), 'Добавить преимущество')
            . Fields::block('Фотографии галереи', Fields::rows($h['gallery'], [Fields::class, 'galleryRow']), Fields::galleryRow([]), 'Добавить фото');
    }

    public static function staff(array $c): string
    {
        $s = $c['staff'];
        return Fields::text('Заголовок', 'content[staff][title]', $s['title'])
            . Fields::text('Подзаголовок', 'content[staff][subtitle]', $s['subtitle'])
            . Fields::block('Сотрудники', Fields::rows($s['members'], [Fields::class, 'memberRow']), Fields::memberRow([]), 'Добавить сотрудника');
    }

    public static function events(array $c): string
    {
        $ev = $c['events'];
        return Fields::text('Заголовок', 'content[events][title]', $ev['title'])
            . Fields::text('Подзаголовок', 'content[events][subtitle]', $ev['subtitle'])
            . Fields::block('Мероприятия', Fields::rows($ev['items'], [Fields::class, 'eventRow']), Fields::eventRow([]), 'Добавить мероприятие');
    }

    public static function pricing(array $c): string
    {
        $p = $c['pricing'];
        return Fields::text('Заголовок', 'content[pricing][title]', $p['title'])
            . Fields::text('Подзаголовок', 'content[pricing][subtitle]', $p['subtitle'])
            . Fields::textarea('Примечание под тарифами', 'content[pricing][note]', $p['note'], 2)
            . Fields::block('Тарифы', Fields::rows($p['plans'], [Fields::class, 'planRow']), Fields::planRow([]), 'Добавить тариф');
    }

    public static function contacts(array $c): string
    {
        $ct = $c['contacts'];
        return Fields::text('Телефон', 'content[contacts][phone]', $ct['phone'])
            . Fields::text('Почта', 'content[contacts][email]', $ct['email'])
            . Fields::text('Адрес', 'content[contacts][address]', $ct['address'])
            . Fields::text('Часы работы', 'content[contacts][hours]', $ct['hours'])
            . Fields::textarea('Как нас найти', 'content[contacts][note]', $ct['note'], 4);
    }

    public static function brand(array $c): string
    {
        return Fields::image('Логотип сайта', 'content[brand][logo]', $c['brand']['logo'], true);
    }
}
