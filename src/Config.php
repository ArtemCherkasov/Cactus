<?php

declare(strict_types=1);

namespace Kaktus;

/**
 * Пути, лимиты и доступы приложения.
 */
final class Config
{
    // Демо-пароль. На продакшене задайте переменную окружения ADMIN_PASSWORD
    // (например, SetEnv ADMIN_PASSWORD "свой_пароль" в .htaccess).
    private const FALLBACK_ADMIN_PASSWORD = 'Kaktus_2026_12';

    /** Корень проекта (без завершающего слэша). */
    public static function root(): string
    {
        return dirname(__DIR__);
    }

    public static function contentFile(): string
    {
        return self::root() . '/content/site.json';
    }

    /** Каталог загрузок относительно корня сайта. */
    public static function uploadDir(): string
    {
        return 'assets/uploads';
    }

    public static function uploadDirAbs(): string
    {
        return self::root() . '/' . self::uploadDir();
    }

    public static function maxUploadBytes(): int
    {
        return 10 * 1024 * 1024;
    }

    /** Лимит для видео (учитывайте upload_max_filesize/post_max_size в php.ini). */
    public static function maxVideoBytes(): int
    {
        return 32 * 1024 * 1024;
    }

    public static function adminPassword(): string
    {
        return self::hasEnvPassword() ? (string)getenv('ADMIN_PASSWORD') : self::FALLBACK_ADMIN_PASSWORD;
    }

    /** Задан ли пароль через окружение (для предупреждения в админке). */
    public static function hasEnvPassword(): bool
    {
        $fromEnv = getenv('ADMIN_PASSWORD');
        return is_string($fromEnv) && $fromEnv !== '';
    }
}
