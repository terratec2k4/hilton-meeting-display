<?php
namespace HMD\Core;

class ModuleManager {

    public static function register() {

        $modules = [
            'Displays',
            'Rooms',
            'Galleries',
            'Templates',
            'Meetings',
            'Weather',
            'Renderer'
        ];

        foreach ($modules as $module) {
            self::loadModule($module);
        }

        if (defined('WP_DEBUG') && WP_DEBUG) {

            error_log(sprintf(
                '[HMD %s] ModuleManager loaded | URI=%s | AJAX=%s | ADMIN=%s',
                HMD_VERSION,
                $_SERVER['REQUEST_URI'] ?? '-',
                function_exists('wp_doing_ajax') && wp_doing_ajax() ? 'YES' : 'NO',
                function_exists('is_admin') && is_admin() ? 'YES' : 'NO'
            ));

        }
    }

    private static function loadModule($module) {

        $file = dirname(__DIR__) . '/Modules/' . $module . '/Module.php';

        if (file_exists($file)) {
            require_once $file;
        }

        $class = 'HMD\\Modules\\' . $module . '\\Module';

        if (class_exists($class)) {
            $instance = new $class();

            if (method_exists($instance, 'register')) {
                $instance->register();
            }
        }
    }
}
