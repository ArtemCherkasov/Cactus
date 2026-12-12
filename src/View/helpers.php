<?php
/**
 * Глобальные помощники шаблонов. Сознательно оставлены функциями ради читаемости
 * разметки: e(), tel_href(), asset(), icon().
 */

declare(strict_types=1);

use Kaktus\Config;
use Kaktus\View\Icons;

/** Экранирование вывода (защита от XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Телефон, пригодный для ссылки tel: — только цифры и ведущий плюс. */
function tel_href(string $phone): string
{
    return 'tel:' . preg_replace('/[^+\d]/', '', $phone);
}

/**
 * Ссылка на статику с версией по времени изменения файла.
 * Адрес вида `../assets/css/admin.css` приводится к пути от корня проекта.
 */
function asset(string $url): string
{
    static $versions = [];

    if (!array_key_exists($url, $versions)) {
        $relative = ltrim((string)preg_replace('~^(\.\./)+~', '', $url), '/');
        $file = Config::root() . '/' . $relative;
        $versions[$url] = is_file($file) ? (string)filemtime($file) : '';
    }

    return $versions[$url] === '' ? $url : $url . '?v=' . $versions[$url];
}

/** SVG-иконка из встроенного набора. */
function icon(string $name, int $size = 20): string
{
    return Icons::svg($name, $size);
}
