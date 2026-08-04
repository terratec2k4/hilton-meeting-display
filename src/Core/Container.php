<?php

namespace HMD\Core;

defined('ABSPATH') || exit;

/**
 * HMD Service Container
 *
 * BUILD: 0.9.5.6-alpha1
 * Commit: C001.3
 */
final class Container
{
    /**
     * @var array<string,mixed>
     */
    private static array $services = [];

    public static function set(string $id, mixed $service): void
    {
        self::$services[$id] = $service;
    }

    public static function has(string $id): bool
    {
        return array_key_exists($id, self::$services);
    }

    public static function get(string $id, mixed $default = null): mixed
    {
        return self::$services[$id] ?? $default;
    }

    public static function remove(string $id): void
    {
        unset(self::$services[$id]);
    }

    public static function all(): array
    {
        return self::$services;
    }

    public static function clear(): void
    {
        self::$services = [];
    }
}
