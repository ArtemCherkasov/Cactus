<?php

declare(strict_types=1);

namespace Kaktus\Content;

use Kaktus\Config;
use Kaktus\View\Icons;

/**
 * Приведение данных из формы админки к безопасной структуре разделов.
 */
final class Sanitizer
{
    private const STAFF_PHOTOS = [
        'assets/images/staff-1.webp',
        'assets/images/staff-2.webp',
        'assets/images/staff-3.webp',
        'assets/images/staff-4.webp',
    ];

    private const GALLERY_PHOTOS = [
        'assets/images/home-1.webp',
        'assets/images/home-2.webp',
        'assets/images/home-3.webp',
    ];

    private const EVENT_PHOTOS = [
        'assets/images/event-1.webp',
        'assets/images/event-2.webp',
        'assets/images/event-3.webp',
    ];

    private const LOGO = 'assets/images/logo.webp';

    private PhotoResolver $photos;
    private VideoResolver $videos;
    private Notes $notes;

    public function __construct(PhotoResolver $photos, VideoResolver $videos, Notes $notes)
    {
        $this->photos = $photos;
        $this->videos = $videos;
        $this->notes = $notes;
    }

    public static function create(): self
    {
        return new self(new PhotoResolver(Config::root()), new VideoResolver(Config::root()), new Notes());
    }

    /** Данные раздела формы → структура для site.json (null — неизвестный раздел). */
    public function section(string $section, array $in): ?array
    {
        switch ($section) {
            case 'home':
                return $this->home($in);
            case 'staff':
                return $this->staff($in);
            case 'events':
                return $this->events($in);
            case 'pricing':
                return $this->pricing($in);
            case 'contacts':
                return $this->contacts($in);
            case 'brand':
                return $this->brand($in);
            default:
                return null;
        }
    }

    public function home(array $in): array
    {
        $validIcons = array_keys(Icons::features());
        return [
            'heroBadge' => Normalizer::str($in['heroBadge'] ?? ''),
            'heroTitle' => Normalizer::str($in['heroTitle'] ?? ''),
            'heroSubtitle' => Normalizer::str($in['heroSubtitle'] ?? ''),
            'heroPrimaryCta' => Normalizer::str($in['heroPrimaryCta'] ?? ''),
            'heroSecondaryCta' => Normalizer::str($in['heroSecondaryCta'] ?? ''),
            'aboutTitle' => Normalizer::str($in['aboutTitle'] ?? ''),
            'galleryTitle' => Normalizer::str($in['galleryTitle'] ?? ''),
            'aboutParagraphs' => Normalizer::lines(Normalizer::str($in['aboutParagraphs'] ?? '')),
            'stats' => Normalizer::rows($in['stats'] ?? [], ['value', 'label']),
            'features' => Normalizer::rows(
                $in['features'] ?? [],
                ['icon', 'title', 'text'],
                static function (array $item) use ($validIcons): array {
                    if (!in_array($item['icon'], $validIcons, true)) {
                        $item['icon'] = 'star';
                    }
                    return $item;
                }
            ),
            'gallery' => $this->gallery($in['gallery'] ?? []),
        ];
    }

    public function staff(array $in): array
    {
        return [
            'title' => Normalizer::str($in['title'] ?? ''),
            'subtitle' => Normalizer::str($in['subtitle'] ?? ''),
            'members' => $this->members($in['members'] ?? []),
        ];
    }

    public function events(array $in): array
    {
        return [
            'title' => Normalizer::str($in['title'] ?? ''),
            'subtitle' => Normalizer::str($in['subtitle'] ?? ''),
            'items' => $this->eventItems($in['items'] ?? []),
        ];
    }

    public function pricing(array $in): array
    {
        return [
            'title' => Normalizer::str($in['title'] ?? ''),
            'subtitle' => Normalizer::str($in['subtitle'] ?? ''),
            'note' => Normalizer::str($in['note'] ?? ''),
            'plans' => Normalizer::rows(
                $in['plans'] ?? [],
                ['name', 'tag', 'price', 'period', 'description'],
                static function (array $item, array $row): array {
                    $item['features'] = Normalizer::lines(Normalizer::str($row['features'] ?? ''));
                    $item['highlight'] = !empty($row['highlight']);
                    return $item;
                },
                ['name', 'price', 'description']
            ),
        ];
    }

    public function contacts(array $in): array
    {
        return [
            'phone' => Normalizer::str($in['phone'] ?? ''),
            'email' => Normalizer::str($in['email'] ?? ''),
            'address' => Normalizer::str($in['address'] ?? ''),
            'hours' => Normalizer::str($in['hours'] ?? ''),
            'note' => Normalizer::str($in['note'] ?? ''),
        ];
    }

    public function brand(array $in): array
    {
        return [
            'logo' => $this->photo($in['logo'] ?? '', [self::LOGO], 0),
        ];
    }

    private function members(array $rows): array
    {
        $rows = Normalizer::rows($rows, ['name', 'position', 'bio', 'photo'], null, ['name', 'position', 'bio']);
        foreach ($rows as $i => &$row) {
            $row['photo'] = $this->photo($row['photo'] ?? '', self::STAFF_PHOTOS, $i);
        }
        unset($row);
        return $rows;
    }

    /** Галерея главной: фото и видео вперемешку. */
    private function gallery(array $rows): array
    {
        $rows = Normalizer::rows($rows, ['type', 'src', 'alt', 'poster'], null, ['src', 'alt']);

        $items = [];
        foreach ($rows as $row) {
            if ($row['type'] === 'video' || VideoResolver::looksLikeVideo($row['src'])) {
                $src = $this->videos->resolve($row['src']);
                if ($src === '') {
                    if ($row['src'] !== '') {
                        $this->notes->add('Видео «' . $row['src'] . '» не найдено — блок пропущен.');
                    }
                    continue;
                }
                $items[] = [
                    'type' => 'video',
                    'src' => $src,
                    'alt' => $row['alt'],
                    'poster' => $this->photos->resolve($row['poster']),
                ];
                continue;
            }

            $items[] = [
                'type' => 'image',
                'src' => $this->photo($row['src'], self::GALLERY_PHOTOS, count($items)),
                'alt' => $row['alt'],
            ];
        }

        return $items;
    }

    private function eventItems(array $rows): array
    {
        $rows = Normalizer::rows($rows, ['date', 'title', 'description', 'photo'], null, ['date', 'title', 'description']);
        foreach ($rows as $i => &$row) {
            $row['photo'] = $this->photo($row['photo'] ?? '', self::EVENT_PHOTOS, $i);
        }
        unset($row);
        return $rows;
    }

    /** Фото из формы с подстановкой стандартного; замена попадает в Notes. */
    private function photo($value, array $defaults, int $index): string
    {
        $resolved = $this->photos->resolve($value);
        if ($resolved !== '') {
            return $resolved;
        }
        $original = Normalizer::str($value);
        if ($original !== '') {
            $this->notes->add('Файл «' . $original . '» не найден — подставлено стандартное фото.');
        }
        return $this->photos->fallback($defaults, $index);
    }
}
