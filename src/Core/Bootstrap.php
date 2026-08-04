<?php

namespace HMD\Core;

defined('ABSPATH') || exit;

final class Bootstrap
{
    public static function init(): void
    {
        Configuration::init();

        Container::set('config', Configuration::class);
        Container::set('logger', Logger::class);
        Container::set('registry', ModuleRegistry::class);

        self::load();
    }

    private static function load(): void
    {
        if (class_exists('HMD\\Admin\\Admin')) {
            \HMD\Admin\Admin::register();
        }

        ModuleManager::register();

        Logger::debug('Bootstrap initialized');
    }
}
