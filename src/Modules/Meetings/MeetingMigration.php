<?php
namespace HMD\Modules\Meetings;
defined('ABSPATH')||exit;
final class MeetingMigration {
 private const SCHEMA_VERSION='4';
 public static function run():void{
  if(get_option('hmd_meeting_schema_version')===self::SCHEMA_VERSION)return;
  global $wpdb;$t=$wpdb->prefix.'hmd_meetings';$exists=$wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s",$t));
  if($exists!==$t){$c=$wpdb->get_charset_collate();$sql="CREATE TABLE $t (id bigint(20) unsigned NOT NULL AUTO_INCREMENT,uuid varchar(36) NOT NULL,name varchar(190) NOT NULL,company varchar(190) NOT NULL DEFAULT '',company_logo_id bigint(20) unsigned NOT NULL DEFAULT 0,room_id bigint(20) unsigned NOT NULL DEFAULT 0,display_id bigint(20) unsigned NOT NULL DEFAULT 0,template_id varchar(36) NOT NULL DEFAULT '',privacy_level varchar(20) NOT NULL DEFAULT 'public',show_in_directory tinyint(1) NOT NULL DEFAULT 1,event_date date NOT NULL,start_time time NOT NULL,end_time time NOT NULL,starts_at datetime NULL,ends_at datetime NULL,status varchar(20) NOT NULL DEFAULT 'active',created_at datetime NOT NULL,updated_at datetime NOT NULL,PRIMARY KEY (id),UNIQUE KEY uuid (uuid),KEY event_date (event_date),KEY starts_at (starts_at),KEY ends_at (ends_at),KEY room_id (room_id),KEY display_id (display_id)) $c";$wpdb->query($sql);$exists=$wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s",$t));if($exists!==$t)return;}else{
   self::column($t,'display_id',"bigint(20) unsigned NOT NULL DEFAULT 0 AFTER room_id");
   self::column($t,'template_id',"varchar(36) NOT NULL DEFAULT '' AFTER display_id");
   self::column($t,'starts_at',"datetime NULL AFTER end_time");
   self::column($t,'ends_at',"datetime NULL AFTER starts_at");
   self::index($t,'display_id',"KEY display_id (display_id)");
   self::index($t,'starts_at',"KEY starts_at (starts_at)");
   self::index($t,'ends_at',"KEY ends_at (ends_at)");
  }
  self::column($t,'privacy_level',"varchar(20) NOT NULL DEFAULT 'public' AFTER template_id");
  self::column($t,'show_in_directory',"tinyint(1) NOT NULL DEFAULT 1 AFTER privacy_level");
  $wpdb->query("UPDATE $t SET starts_at=CONCAT(event_date,' ',start_time) WHERE starts_at IS NULL");
  $wpdb->query("UPDATE $t SET ends_at=CONCAT(event_date,' ',end_time) WHERE ends_at IS NULL");
  $mt=$wpdb->prefix.'hmd_meeting_displays';$c=$wpdb->get_charset_collate();
  $wpdb->query("CREATE TABLE IF NOT EXISTS $mt (meeting_id bigint(20) unsigned NOT NULL,display_id bigint(20) unsigned NOT NULL,PRIMARY KEY (meeting_id,display_id),KEY display_id (display_id)) $c");
  $wpdb->query("INSERT IGNORE INTO $mt (meeting_id,display_id) SELECT id,display_id FROM $t WHERE display_id>0");
  $mr=$wpdb->prefix.'hmd_meeting_rooms';
  $wpdb->query("CREATE TABLE IF NOT EXISTS $mr (meeting_id bigint(20) unsigned NOT NULL,room_id bigint(20) unsigned NOT NULL,PRIMARY KEY (meeting_id,room_id),KEY room_id (room_id)) $c");
  $wpdb->query("INSERT IGNORE INTO $mr (meeting_id,room_id) SELECT id,room_id FROM $t WHERE room_id>0");
  update_option('hmd_meeting_schema_version',self::SCHEMA_VERSION,false);
 }
 private static function column(string $t,string $name,string $definition):void{global $wpdb;$found=$wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM `$t` LIKE %s",$name));if(!$found)$wpdb->query("ALTER TABLE `$t` ADD COLUMN `$name` $definition");}
 private static function index(string $t,string $name,string $definition):void{global $wpdb;$found=$wpdb->get_var($wpdb->prepare("SHOW INDEX FROM `$t` WHERE Key_name=%s",$name));if(!$found)$wpdb->query("ALTER TABLE `$t` ADD $definition");}
}
