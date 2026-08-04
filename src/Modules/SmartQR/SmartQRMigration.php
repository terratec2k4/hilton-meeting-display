<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR;

defined('ABSPATH') || exit;

final class SmartQRMigration
{
    public static function run(): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'hmd_smart_qr';
        $charset = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            meeting_id BIGINT UNSIGNED NOT NULL,
            token VARCHAR(64) NOT NULL,
            title VARCHAR(255) NOT NULL DEFAULT '',
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            privacy_level VARCHAR(20) NOT NULL DEFAULT 'public',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY token (token),
            KEY meeting_id (meeting_id),
            KEY status (status)
        ) {$charset};";

        dbDelta($sql);
    }
}
