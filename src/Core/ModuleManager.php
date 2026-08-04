<?php

namespace HMD\Core;

defined('ABSPATH') || exit;

final class ModuleManager
{
    /**
     * Backward-compatible module list.
     * In future versions this list will be populated by ModuleRegistry.
     */
    private static array $defaultModules = [
        'Displays',
        'Rooms',
        'Galleries',
        'Templates',
        'Meetings',
        'SmartQR',
        'Weather',
        'Renderer',
    ];

    public static function register(): void
    {
        foreach (self::$defaultModules as $module) {
            ModuleRegistry::register($module);
        }

        foreach (ModuleRegistry::all() as $definition) {
            if (!($definition['enabled'] ?? true)) {
                continue;
            }

            self::loadModule($definition['id']);
        }

        Logger::debug('ModuleManager initialized', [
            'modules' => count(ModuleRegistry::all())
        ]);
    }

    private static function loadModule(string $module): void
    {
        $file = dirname(__DIR__) . '/Modules/' . $module . '/Module.php';

        if (is_file($file)) {
            require_once $file;
        }

        $class = 'HMD\\Modules\\' . $module . '\\Module';

        if (!class_exists($class)) {
            Logger::warning('Module class not found', ['module' => $module]);
            return;
        }

        $instance = new $class();

        if (method_exists($instance, 'register')) {
            $instance->register();
        } else {
            Logger::warning('Module register() missing', ['module' => $module]);
        }
    }
}
