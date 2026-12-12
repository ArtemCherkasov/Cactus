<?php

declare(strict_types=1);

namespace Kaktus\Content;

/**
 * Базовый резолвер путей к файлам внутри проекта: отбрасывает внешние URL,
 * выход за корень проекта, каталоги и файлы с неподходящим расширением.
 */
abstract class PathResolver
{
    private string $root;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/\\');
    }

    /** @return string[] допустимые префиксы пути относительно корня сайта */
    abstract protected function prefixes(): array;

    /** Регулярное выражение для допустимых расширений. */
    abstract protected function extensionPattern(): string;

    /** Путь из формы → безопасный путь относительно корня сайта ('' — если файла нет). */
    public function resolve($value): string
    {
        $path = str_replace('\\', '/', Normalizer::str($value));
        if ($path === '') {
            return '';
        }
        if (preg_match('~^([a-z][a-z0-9+.-]*:|//)~i', $path)) {
            return '';
        }

        $root = realpath($this->root);
        $absolute = realpath($this->root . '/' . ltrim($path, '/'));
        if ($root === false || $absolute === false || !is_file($absolute)) {
            return '';
        }
        if (strncmp($absolute, $root . DIRECTORY_SEPARATOR, strlen($root) + 1) !== 0) {
            return '';
        }
        if (!preg_match($this->extensionPattern(), $absolute)) {
            return '';
        }

        $relative = str_replace('\\', '/', substr($absolute, strlen($root) + 1));
        foreach ($this->prefixes() as $prefix) {
            if (strncmp($relative, $prefix, strlen($prefix)) === 0) {
                return $relative;
            }
        }
        return '';
    }
}
