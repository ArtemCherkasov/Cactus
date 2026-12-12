<?php

declare(strict_types=1);

namespace Kaktus\Admin;

use Kaktus\View\Icons;

/**
 * Конструкторы полей и повторяемых блоков формы админки.
 * Имена полей: content[...][ROW_INDEX][...], где ROW_INDEX — уникальный индекс строки.
 */
final class Fields
{
    /**
     * Уникальный индекс строки. Формат связан с регуляркой в assets/js/admin.js
     * (/r\d+_[a-z0-9]+/): при изменении формата клонированные строки получат
     * одинаковые индексы и молча схлопнутся при сохранении.
     */
    public static function rowId(): string
    {
        return 'r' . time() . '_' . bin2hex(random_bytes(2));
    }

    public static function text(string $label, string $name, string $value, string $placeholder = ''): string
    {
        return '<div class="field">'
            . '<label class="field__label" for="' . e($name) . '">' . e($label) . '</label>'
            . '<input class="field__input" type="text" id="' . e($name) . '" name="' . e($name)
            . '" value="' . e($value) . '"' . ($placeholder !== '' ? ' placeholder="' . e($placeholder) . '"' : '') . '>'
            . '</div>';
    }

    public static function textarea(string $label, string $name, string $value, int $rows = 4, string $hint = ''): string
    {
        return '<div class="field field--full">'
            . '<label class="field__label" for="' . e($name) . '">' . e($label) . '</label>'
            . '<textarea class="field__input field__input--area" id="' . e($name) . '" name="' . e($name)
            . '" rows="' . $rows . '">' . e($value) . '</textarea>'
            . ($hint !== '' ? '<p class="field__hint">' . e($hint) . '</p>' : '')
            . '</div>';
    }

    public static function select(string $label, string $name, string $value, array $options, bool $full = false): string
    {
        $html = '<div class="field' . ($full ? ' field--full' : '') . '">'
            . '<label class="field__label" for="' . e($name) . '">' . e($label) . '</label>'
            . '<select class="field__input field__select" id="' . e($name) . '" name="' . e($name) . '">';
        foreach ($options as $key => $caption) {
            $html .= '<option value="' . e((string)$key) . '"' . ((string)$key === $value ? ' selected' : '') . '>' . e($caption) . '</option>';
        }
        return $html . '</select></div>';
    }

    public static function iconSelect(string $label, string $name, string $value): string
    {
        return self::select($label, $name, $value, Icons::features());
    }

    /**
     * Поле картинки: превью текущего фото + выбор файла с устройства.
     * Путь на сервере хранится в hidden-поле, чтобы он не терялся при сохранении.
     */
    public static function image(string $label, string $name, string $value, bool $full = false): string
    {
        $thumb = $value !== ''
            ? '<img class="field__thumb-img" src="' . e(asset('../' . $value)) . '" alt="" loading="lazy">'
            : '<span class="field__thumb-empty">нет фото</span>';

        return '<div class="field field--image' . ($full ? ' field--full' : '') . '">'
            . '<span class="field__label">' . e($label) . '</span>'
            . '<div class="field__image-row">'
            . '<span class="field__thumb">' . $thumb . '</span>'
            . '<label class="field__file">'
            . '<input class="field__file-input" type="file" name="' . e($name) . '" accept="image/*">'
            . '<span class="field__hint">Выберите фото на устройстве — оно загрузится при сохранении. '
            . 'JPG, PNG или WEBP до 10 МБ.</span>'
            . '</label>'
            . '</div>'
            . '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">'
            . '</div>';
    }

    /**
     * Поле файла галереи: фото или видео. Для видео вместо миниатюры — метка.
     */
    public static function media(string $label, string $name, string $value, bool $isVideo, bool $full = false): string
    {
        if ($value === '') {
            $thumb = '<span class="field__thumb-empty">нет файла</span>';
        } elseif ($isVideo) {
            $thumb = '<span class="field__thumb-badge">видео</span>';
        } else {
            $thumb = '<img class="field__thumb-img" src="' . e(asset('../' . $value)) . '" alt="" loading="lazy">';
        }

        return '<div class="field field--image' . ($full ? ' field--full' : '') . '">'
            . '<span class="field__label">' . e($label) . '</span>'
            . '<div class="field__image-row">'
            . '<span class="field__thumb">' . $thumb . '</span>'
            . '<label class="field__file">'
            . '<input class="field__file-input" type="file" name="' . e($name) . '" accept="image/*,video/*">'
            . '<span class="field__hint">Фото (JPG, PNG, WEBP до 10 МБ) или видео (MP4, WEBM до 32 МБ) — '
            . 'загрузится при сохранении. Превью для видео снимется автоматически.</span>'
            . '</label>'
            . '</div>'
            . '<input type="hidden" class="js-poster-capture" name="' . e(self::posterDataName($name)) . '" value="">'
            . '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">'
            . '</div>';
    }

    /** content[home][gallery][r1][src] → content[home][gallery][r1][poster_data] */
    private static function posterDataName(string $name): string
    {
        return (string)preg_replace('~\[src\]$~', '[poster_data]', $name);
    }

    public static function textRow(string $label, string $prefix, string|int $index, string $field, string $value, string $placeholder = ''): string
    {
        return self::text($label, self::rowName($prefix, $index, $field), $value, $placeholder);
    }

    public static function textareaRow(string $label, string $prefix, string|int $index, string $field, string $value, int $rows = 4, string $hint = ''): string
    {
        return self::textarea($label, self::rowName($prefix, $index, $field), $value, $rows, $hint);
    }

    public static function iconSelectRow(string $label, string $prefix, string|int $index, string $field, string $value): string
    {
        return self::iconSelect($label, self::rowName($prefix, $index, $field), $value);
    }

    public static function selectRow(string $label, string $prefix, string|int $index, string $field, string $value, array $options): string
    {
        return self::select($label, self::rowName($prefix, $index, $field), $value, $options);
    }

    public static function imageRow(string $label, string $prefix, string|int $index, string $field, string $value): string
    {
        return self::image($label, self::rowName($prefix, $index, $field), $value);
    }

    public static function mediaRow(string $label, string $prefix, string|int $index, string $field, string $value, bool $isVideo): string
    {
        return self::media($label, self::rowName($prefix, $index, $field), $value, $isVideo);
    }

    public static function row(string $inner): string
    {
        return '<div class="rep__row">'
            . '<div class="rep__row-main">' . $inner . '</div>'
            . '<button type="button" class="rep__remove js-rep-remove" aria-label="Удалить блок" title="Удалить блок">'
            . Icons::svg('trash', 16)
            . '</button>'
            . '</div>';
    }

    public static function block(string $title, string $rowsHtml, string $templateHtml, string $addLabel): string
    {
        return '<section class="rep" data-rep>'
            . '<div class="rep__head"><h3 class="rep__title">' . e($title) . '</h3>'
            . '<button type="button" class="btn btn--small btn--outline js-rep-add">' . e($addLabel) . '</button></div>'
            . '<div class="rep__list">' . $rowsHtml . '</div>'
            . '<template class="rep__template">' . $templateHtml . '</template>'
            . '</section>';
    }

    /** Собирает HTML строк списка: $build вызывается для каждой строки (и для пустой — шаблон). */
    public static function rows(array $list, callable $build): string
    {
        $html = '';
        foreach ($list as $row) {
            $html .= $build(is_array($row) ? $row : []);
        }
        return $html;
    }

    /* ---------------- Строки повторяемых блоков ---------------- */

    public static function statRow(array $s): string
    {
        $id = self::rowId();
        return self::row(
            self::textRow('Значение', 'content[home][stats]', $id, 'value', $s['value'] ?? '')
            . self::textRow('Подпись', 'content[home][stats]', $id, 'label', $s['label'] ?? '')
        );
    }

    public static function featureRow(array $f): string
    {
        $id = self::rowId();
        return self::row(
            self::iconSelectRow('Иконка', 'content[home][features]', $id, 'icon', $f['icon'] ?? 'star')
            . self::textRow('Заголовок', 'content[home][features]', $id, 'title', $f['title'] ?? '')
            . self::textareaRow('Описание', 'content[home][features]', $id, 'text', $f['text'] ?? '', 2)
        );
    }

    public static function galleryRow(array $g): string
    {
        $id = self::rowId();
        $type = ($g['type'] ?? 'image') === 'video' ? 'video' : 'image';
        return self::row(
            self::selectRow('Тип', 'content[home][gallery]', $id, 'type', $type, ['image' => 'Фото', 'video' => 'Видео'])
            . self::mediaRow('Файл', 'content[home][gallery]', $id, 'src', $g['src'] ?? '', $type === 'video')
            . self::imageRow('Превью (кадр для видео)', 'content[home][gallery]', $id, 'poster', $g['poster'] ?? '')
            . self::textRow('Подпись', 'content[home][gallery]', $id, 'alt', $g['alt'] ?? '')
        );
    }

    public static function memberRow(array $m): string
    {
        $id = self::rowId();
        return self::row(
            self::textRow('Имя', 'content[staff][members]', $id, 'name', $m['name'] ?? '')
            . self::textRow('Должность', 'content[staff][members]', $id, 'position', $m['position'] ?? '')
            . self::textareaRow('О себе', 'content[staff][members]', $id, 'bio', $m['bio'] ?? '', 2)
            . self::imageRow('Фото', 'content[staff][members]', $id, 'photo', $m['photo'] ?? '')
        );
    }

    public static function eventRow(array $ev): string
    {
        $id = self::rowId();
        return self::row(
            self::textRow('Дата', 'content[events][items]', $id, 'date', $ev['date'] ?? '', '26 октября')
            . self::textRow('Заголовок', 'content[events][items]', $id, 'title', $ev['title'] ?? '')
            . self::textareaRow('Описание', 'content[events][items]', $id, 'description', $ev['description'] ?? '', 3)
            . self::imageRow('Фото', 'content[events][items]', $id, 'photo', $ev['photo'] ?? '')
        );
    }

    public static function planRow(array $p): string
    {
        $id = self::rowId();
        $highlight = !empty($p['highlight']);
        return self::row(
            self::textRow('Название', 'content[pricing][plans]', $id, 'name', $p['name'] ?? '')
            . self::textRow('Дополнение к названию', 'content[pricing][plans]', $id, 'tag', $p['tag'] ?? '', 'General')
            . self::textRow('Цена', 'content[pricing][plans]', $id, 'price', $p['price'] ?? '', '22 000 ₽')
            . self::textRow('Период', 'content[pricing][plans]', $id, 'period', $p['period'] ?? '', 'в месяц')
            . self::textRow('Краткое описание', 'content[pricing][plans]', $id, 'description', $p['description'] ?? '')
            . self::textareaRow('Что входит (один пункт — одна строка)', 'content[pricing][plans]', $id, 'features', implode("\n", (array)($p['features'] ?? [])), 4)
            . '<label class="field field--checkbox">'
            . '<input type="checkbox" name="content[pricing][plans][' . $id . '][highlight]" value="1"'
            . ($highlight ? ' checked' : '') . '>'
            . '<span>Выделить как «Выбор родителей»</span>'
            . '</label>'
        );
    }

    private static function rowName(string $prefix, string|int $index, string $field): string
    {
        return $prefix . '[' . $index . '][' . $field . ']';
    }
}
