<?php

declare(strict_types=1);

namespace Kaktus\Http;

/**
 * Сессия, CSRF-токены и одноразовые сообщения.
 */
final class Session
{
    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (function_exists('session_set_cookie_params')) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }

    public static function csrf(): string
    {
        self::boot();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return (string)$_SESSION['csrf'];
    }

    public static function checkCsrf($token): bool
    {
        self::boot();
        return is_string($token)
            && !empty($_SESSION['csrf'])
            && hash_equals((string)$_SESSION['csrf'], $token);
    }

    public static function addFlash(string $message): void
    {
        self::boot();
        $_SESSION['flash'][] = $message;
    }

    public static function takeFlash(): array
    {
        self::boot();
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return is_array($messages) ? array_values(array_filter($messages, 'is_string')) : [];
    }

    public static function forget(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
