<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR;

defined('ABSPATH') || exit;

/**
 * Smart QR module bootstrap.
 * First integration point for the Smart QR Engine.
 */
final class Module
{
    public static function register(): void
    {
        // Create/update storage.
        if (class_exists(SmartQRMigration::class)) {
            SmartQRMigration::run();
        }

        // Register routes.
        if (class_exists(Routes::class)) {
            Routes::register();
        }

        // Register admin UI.
        if (class_exists(SmartQRAdmin::class)) {
            SmartQRAdmin::register();
        }
    }

    public static function boot(): void
    {
        // Reserved for runtime hooks in next sprint.
    }
}
