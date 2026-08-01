<?php
namespace HMD\Core;

class Bootstrap {

    public static function init() {
        self::load();
    }

    public static function load() {

        if (class_exists('HMD\\Admin\\Admin')) {
            \HMD\Admin\Admin::register();
        }

        ModuleManager::register();
    }
}
