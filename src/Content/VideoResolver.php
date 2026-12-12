<?php

declare(strict_types=1);

namespace Kaktus\Content;

/**
 * Пути к видео: файлы в assets/media (постоянные) и assets/uploads (загруженные).
 */
final class VideoResolver extends PathResolver
{
    protected function prefixes(): array
    {
        return ['assets/media/', 'assets/uploads/'];
    }

    protected function extensionPattern(): string
    {
        return '/\.(mp4|webm|ogv)$/i';
    }

    /** Похоже ли имя файла на видео (для определения типа блока по пути). */
    public static function looksLikeVideo(string $path): bool
    {
        return (bool)preg_match('/\.(mp4|webm|ogv)$/i', $path);
    }
}
