<?php

namespace HMD\Core;

defined('ABSPATH') || exit;

/**
 * HMD Logger
 *
 * Servicio centralizado de registro de eventos del Core.
 *
 * BUILD: 0.9.5.6-alpha1
 * Commit: C001.1
 */
final class Logger
{
    private static bool $enabled = true;

    public static function debug(string $message, array $context = []): void
    {
        if (!defined('WP_DEBUG') || WP_DEBUG !== true) {
            return;
        }
        self::write('DEBUG', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function enable(bool $enabled = true): void
    {
        self::$enabled = $enabled;
    }

    private static function write(string $level, string $message, array $context = []): void
    {
        if (!self::$enabled) {
            return;
        }

        $prefix = sprintf(
            '[HMD %s] [%s]',
            defined('HMD_VERSION') ? HMD_VERSION : 'DEV',
            $level
        );

        if (!empty($context)) {
            $message .= ' | ' . wp_json_encode($context);
        }

        error_log($prefix . ' ' . $message);
    }
}
