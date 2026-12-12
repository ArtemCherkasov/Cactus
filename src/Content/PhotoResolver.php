<?php

declare(strict_types=1);

namespace Kaktus\Content;

/**
 * Пути к картинкам: «голое» имя ищется в assets/images, допускаются только
 * файлы внутри assets/images и assets/uploads.
 */
final class PhotoResolver extends PathResolver
{
    protected function prefixes(): array
    {
        return ['assets/images/', 'assets/uploads/'];
    }

    protected function extensionPattern(): string
    {
        return '/\.(webp|png|jpe?g|gif|avif)$/i';
    }

    public function resolve($value): string
    {
        $path = str_replace('\\', '/', Normalizer::str($value));
        if ($path !== '' && strpos($path, '/') === false) {
            $value = 'assets/images/' . $path;
        }
        return parent::resolve($value);
    }

    /** Стандартное фото по кругу — только из файлов, которые реально есть. */
    public function fallback(array $candidates, int $index): string
    {
        $existing = [];
        foreach ($candidates as $candidate) {
            $resolved = $this->resolve($candidate);
            if ($resolved !== '') {
                $existing[] = $resolved;
            }
        }
        if ($existing === []) {
            return '';
        }
        return $existing[$index % count($existing)];
    }
}
