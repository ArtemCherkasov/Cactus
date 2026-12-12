<?php

declare(strict_types=1);

namespace Kaktus\Http;

use Kaktus\Config;

/**
 * Вход в админку по одному паролю (без пользователей и базы данных).
 */
final class AdminAuth
{
    public static function password(): string
    {
        return Config::adminPassword();
    }

    public static function isAuthenticated(): bool
    {
        Session::boot();
        return !empty($_SESSION['admin_authenticated']);
    }

    public static function attempt(string $password): bool
    {
        if ($password === '' || !hash_equals(self::password(), $password)) {
            return false;
        }
        Session::boot();
        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        return true;
    }

    public static function logout(): void
    {
        Session::forget();
    }
}
