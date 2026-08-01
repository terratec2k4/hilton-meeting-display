<?php
namespace HMD\Modules\Displays;

defined('ABSPATH') || exit;

final class Module
{
    public static function register(): void
    {
        DisplayMigration::run();
        DisplayAdmin::register();
    }
}
