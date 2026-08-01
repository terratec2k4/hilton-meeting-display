<?php
namespace HMD\Modules\Assignments;
defined('ABSPATH')||exit;
final class AssignmentMigration {
 public static function run():void{global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$t=$wpdb->prefix.'hmd_assignments';$c=$wpdb->get_charset_collate();dbDelta("CREATE TABLE $t (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, uuid varchar(36) NOT NULL, meeting_id bigint(20) unsigned NOT NULL, display_id bigint(20) unsigned NOT NULL, template_id varchar(36) NOT NULL DEFAULT '', starts_at datetime NOT NULL, ends_at datetime NOT NULL, status varchar(20) NOT NULL DEFAULT 'scheduled', created_at datetime NOT NULL, updated_at datetime NOT NULL, PRIMARY KEY  (id), UNIQUE KEY uuid (uuid), KEY display_window (display_id,starts_at,ends_at), KEY meeting_id (meeting_id)) $c;");}
}
