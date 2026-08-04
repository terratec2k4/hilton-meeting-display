<?php

namespace HMD\Core;

defined('ABSPATH') || exit;

/**
 * HMD Module Registry
 *
 * BUILD: 0.9.5.6-alpha1
 * Commit: C001.4
 */
final class ModuleRegistry
{
    /**
     * @var array<string,array<string,mixed>>
     */
    private static array $modules = [];

    /**
     * Register a module.
     */
    public static function register(string $id, array $definition = []): void
    {
        self::$modules[$id] = array_merge([
            'id' => $id,
            'name' => $id,
            'version' => '1.0.0',
            'enabled' => true,
            'priority' => 100,
            'dependencies' => [],
        ], $definition);
    }

    /**
     * Get module definition.
     */
    public static function get(string $id): ?array
    {
        return self::$modules[$id] ?? null;
    }

    /**
     * Return all registered modules.
     */
    public static function all(): array
    {
        return self::$modules;
    }

    /**
     * Check whether a module exists.
     */
    public static function has(string $id): bool
    {
        return isset(self::$modules[$id]);
    }

    /**
     * Remove a module.
     */
    public static function unregister(string $id): void
    {
        unset(self::$modules[$id]);
    }

    /**
     * Remove all modules.
     */
    public static function clear(): void
    {
        self::$modules = [];
    }
}
