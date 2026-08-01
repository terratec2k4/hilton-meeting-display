<?php
namespace HMD\Core;

defined('ABSPATH') || exit;

final class Autoloader {
    public static function register(): void {
        spl_autoload_register(function($class){
            $prefix = 'HMD\\';
            if (strpos($class, $prefix) !== 0) return;
            $file = __DIR__ . '/../' . str_replace('HMD\\', '', $class);
            $file = str_replace('\\', '/', $file) . '.php';
            if (file_exists($file)) require_once $file;
        });
    }
}
