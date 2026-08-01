<?php
namespace HMD\Modules\Assignments;
defined('ABSPATH')||exit;
final class AssignmentRepository {
 private static function table():string{global $wpdb;return $wpdb->prefix.'hmd_assignments';}
 public static function all():array{global $wpdb;return $wpdb->get_results("SELECT * FROM ".self::table()." ORDER BY starts_at DESC",ARRAY_A)?:[];}
 public static function find(int $id):?array{global $wpdb;$r=$wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table()." WHERE id=%d",$id),ARRAY_A);return $r?:null;}
 public static function conflict(int $display,string $start,string $end,int $exclude=0):?array{global $wpdb;$sql="SELECT * FROM ".self::table()." WHERE display_id=%d AND status='scheduled' AND starts_at < %s AND ends_at > %s";$args=[$display,$end,$start];if($exclude){$sql.=" AND id<>%d";$args[]=$exclude;}$sql.=" LIMIT 1";$r=$wpdb->get_row($wpdb->prepare($sql,...$args),ARRAY_A);return $r?:null;}
 public static function hotelNow():string{$tz=new \DateTimeZone((string)apply_filters('hmd_hotel_timezone','Europe/Madrid'));return (new \DateTimeImmutable('now',$tz))->format('Y-m-d H:i:s');}
 public static function activeForDisplay(int $displayId,?string $now=null):?array{global $wpdb;$now=$now?:self::hotelNow();$r=$wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table()." WHERE display_id=%d AND status='scheduled' AND starts_at<=%s AND ends_at>%s ORDER BY starts_at DESC,id DESC LIMIT 1",$displayId,$now,$now),ARRAY_A);return $r?:null;}
 public static function nextForDisplay(int $displayId,?string $now=null):?array{global $wpdb;$now=$now?:self::hotelNow();$r=$wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table()." WHERE display_id=%d AND status='scheduled' AND starts_at>%s ORDER BY starts_at ASC,id ASC LIMIT 1",$displayId,$now),ARRAY_A);return $r?:null;}
 public static function save(int $id,array $d):int{global $wpdb;$now=current_time('mysql');$row=['meeting_id'=>absint($d['meeting_id']??0),'display_id'=>absint($d['display_id']??0),'template_id'=>sanitize_text_field($d['template_id']??''),'starts_at'=>sanitize_text_field($d['starts_at']??''),'ends_at'=>sanitize_text_field($d['ends_at']??''),'status'=>in_array(($d['status']??'scheduled'),['scheduled','cancelled'],true)?$d['status']:'scheduled','updated_at'=>$now];if($id){$wpdb->update(self::table(),$row,['id'=>$id]);return $id;}$row['uuid']=wp_generate_uuid4();$row['created_at']=$now;$wpdb->insert(self::table(),$row);return (int)$wpdb->insert_id;}
 public static function delete(int $id):bool{global $wpdb;return(bool)$wpdb->delete(self::table(),['id'=>$id]);}
}
