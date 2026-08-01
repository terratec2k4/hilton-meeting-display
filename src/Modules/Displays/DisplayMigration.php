<?php
namespace HMD\Modules\Displays;

defined('ABSPATH') || exit;

final class DisplayMigration
{
    public static function run(): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'hmd_displays';

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SHOW TABLES LIKE %s",
                $table
            )
        );

        if (!$exists) {
            return;
        }

        $columns = $wpdb->get_col("SHOW COLUMNS FROM {$table}", 0);

        $required = [
            'uid' => "ADD COLUMN uid varchar(50) NOT NULL DEFAULT ''",
            'room_id' => "ADD COLUMN room_id bigint(20) NOT NULL DEFAULT 0",
            'orientation' => "ADD COLUMN orientation varchar(30) DEFAULT 'horizontal'",
            'resolution' => "ADD COLUMN resolution varchar(50) DEFAULT '1920x1080'",
            'template_id' => "ADD COLUMN template_id bigint(20) NOT NULL DEFAULT 0",
            'status' => "ADD COLUMN status varchar(20) DEFAULT 'active'",
            'display_type' => "ADD COLUMN display_type varchar(20) NOT NULL DEFAULT 'room'",
        ];

        foreach ($required as $column => $sql) {
            if (!in_array($column, $columns, true)) {
                $wpdb->query("ALTER TABLE {$table} {$sql}");
            }
        }

        // Templates use UUID/string identifiers. Older Display tables stored template_id as BIGINT,
        // which converts UUIDs to 0 and makes the idle-template selection appear not to save.
        $templateColumn = $wpdb->get_row("SHOW COLUMNS FROM {$table} LIKE 'template_id'", ARRAY_A);
        if ($templateColumn && stripos((string)($templateColumn['Type'] ?? ''), 'varchar') === false) {
            $wpdb->query("ALTER TABLE {$table} MODIFY COLUMN template_id varchar(64) NOT NULL DEFAULT ''");
        }
    }
}
