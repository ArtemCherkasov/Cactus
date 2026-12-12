<?php

declare(strict_types=1);

namespace Kaktus\Content;

use Kaktus\Config;

/**
 * Хранилище контента: content/site.json поверх значений по умолчанию.
 */
final class Repository
{
    private string $file;
    private ?array $cache = null;
    private bool $corrupt = false;

    public function __construct(string $file)
    {
        $this->file = $file;
    }

    public static function app(): self
    {
        static $instance = null;
        return $instance ??= new self(Config::contentFile());
    }

    /** Контент сайта: дефолты, поверх них — сохранённые разделы. */
    public function read(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $content = Defaults::all();

        if (is_readable($this->file)) {
            $raw = @file_get_contents($this->file);
            $stored = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($stored)) {
                foreach ($content as $section => $defaults) {
                    if (isset($stored[$section]) && is_array($stored[$section])) {
                        $content[$section] = $this->mergeSection($defaults, $stored[$section]);
                    }
                }
            } else {
                // Файл есть, но не читается как JSON — сохранять в него нельзя,
                // иначе потеряются все разделы.
                $this->corrupt = true;
            }
        }

        return $this->cache = $content;
    }

    /** Сохраняет один раздел контента. false — если записать не удалось. */
    public function writeSection(string $section, array $data): bool
    {
        if (!Sections::exists($section)) {
            return false;
        }

        $content = $this->read();
        if ($this->corrupt) {
            return false;
        }
        $content[$section] = $data;

        $dir = dirname($this->file);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $json = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        $tmp = $this->file . '.tmp';
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) {
            return false;
        }
        if (!@rename($tmp, $this->file)) {
            @unlink($tmp);
            if (@file_put_contents($this->file, $json, LOCK_EX) === false) {
                return false;
            }
        }

        $this->cache = $content;
        return true;
    }

    /**
     * Сливает раздел с дефолтами и держит ожидаемые типы: если в файле
     * строка вместо списка, админка не должна падать.
     */
    private function mergeSection(array $defaults, array $stored): array
    {
        $merged = array_replace($defaults, $stored);

        foreach ($defaults as $key => $default) {
            $value = $merged[$key] ?? $default;

            if (is_array($default)) {
                $rows = is_array($value) ? $value : $default;
                $sample = $default === [] ? null : reset($default);
                if (is_array($sample)) {
                    $rows = array_values(array_filter($rows, 'is_array'));
                } elseif (is_string($sample)) {
                    $rows = array_values(array_filter(array_map(static function ($item): string {
                        return is_scalar($item) ? (string)$item : '';
                    }, $rows), static function (string $item): bool {
                        return $item !== '';
                    }));
                }
                $merged[$key] = $rows;
            } elseif (is_string($default)) {
                $merged[$key] = is_scalar($value) ? (string)$value : $default;
            } elseif (is_bool($default)) {
                $merged[$key] = (bool)$value;
            }
        }

        return $merged;
    }
}
