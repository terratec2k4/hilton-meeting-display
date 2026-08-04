<?php
declare(strict_types=1);

namespace HMD\Core\Services;

/**
 * RequestContext
 *
 * Centraliza la información del contexto de ejecución.
 * BUILD-0.9.5.6
 */
final class RequestContext
{
    private function __construct()
    {
    }

    public static function isAjax(): bool
    {
        return function_exists('wp_doing_ajax') && wp_doing_ajax();
    }

    public static function action(): ?string
    {
        if (!self::isAjax()) {
            return null;
        }

        return isset($_REQUEST['action'])
            ? sanitize_key((string) $_REQUEST['action'])
            : null;
    }

    public static function isDisplayState(): bool
    {
        return self::action() === 'hmd_display_state';
    }

    public static function isAdmin(): bool
    {
        return function_exists('is_admin')
            && is_admin()
            && !self::isAjax();
    }

    public static function isFrontend(): bool
    {
        return !self::isAdmin() && !self::isAjax();
    }

    public static function displayUid(): ?string
    {
        if (!isset($_REQUEST['uid'])) {
            return null;
        }

        return sanitize_text_field((string) $_REQUEST['uid']);
    }

    public static function clientIp(): ?string
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }

    public static function userAgent(): ?string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? null;
    }

    public static function requestTime(): float
    {
        return $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
    }
}
