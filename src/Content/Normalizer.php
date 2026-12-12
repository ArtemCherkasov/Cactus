<?php

declare(strict_types=1);

namespace Kaktus\Content;

/**
 * Приведение значений из формы к ожидаемым типам.
 */
final class Normalizer
{
    /** Скаляр → обрезанная строка, всё остальное → ''. */
    public static function str($value): string
    {
        return is_scalar($value) ? trim((string)$value) : '';
    }

    /** Текст «один пункт — одна строка» → список строк. */
    public static function lines(?string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string)$text) ?: [];
        $list = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '') {
                $list[] = $line;
            }
        }
        return $list;
    }

    /**
     * Список строк формы → список массивов с заданными полями.
     * Пустые строки отбрасываются: «пустота» считается только по $contentFields.
     */
    public static function rows($value, array $fields, ?callable $extra = null, array $contentFields = []): array
    {
        if ($contentFields === []) {
            $contentFields = $fields;
        }

        $rows = [];
        foreach ((array)$value as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [];
            $empty = true;
            foreach ($fields as $field) {
                $item[$field] = self::str($row[$field] ?? '');
                if (in_array($field, $contentFields, true) && $item[$field] !== '') {
                    $empty = false;
                }
            }
            if ($extra !== null) {
                $item = $extra($item, $row);
            }
            if (!$empty) {
                $rows[] = $item;
            }
        }
        return $rows;
    }
}
