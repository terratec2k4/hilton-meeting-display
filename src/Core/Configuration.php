<?php

namespace HMD\Core;

defined('ABSPATH') || exit;

/**
 * HMD Configuration
 *
 * BUILD: 0.9.5.6-alpha1
 * Commit: C001.2
 */
final class Configuration
{
    /**
     * Runtime configuration values.
     *
     * @var array<string,mixed>
     */
    private static array $config = [
        'debug' => false,
        'log_enabled' => true,
        'module_autodiscovery' => false,
    ];

    /**
     * Initialize configuration.
     */
    public static function init(): void
    {
        self::$config['debug'] = defined('WP_DEBUG') && WP_DEBUG;
    }

    /**
     * Get a configuration value.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$config[$key] ?? $default;
    }

    /**
     * Set a runtime configuration value.
     */
    public static function set(string $key, mixed $value): void
    {
        self::$config[$key] = $value;
    }

    /**
     * Return all configuration values.
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        return self::$config;
    }
}
