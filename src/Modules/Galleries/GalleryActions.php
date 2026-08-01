<?php
namespace HMD\Modules\Galleries;
defined('ABSPATH') || exit;
final class GalleryActions {
 public static function register(): void { add_action('admin_post_hmd_gallery_save',[self::class,'save']); add_action('admin_post_hmd_gallery_delete',[self::class,'delete']); }
 private static function auth(string $a): void { if(!current_user_can('manage_options'))wp_die('No autorizado.'); check_admin_referer('hmd_gallery_'.$a); }
 public static function save(): void { self::auth('save'); $id=sanitize_text_field(wp_unslash($_POST['gallery_id']??'')); $raw=sanitize_text_field(wp_unslash($_POST['attachment_ids']??'')); $ids=array_values(array_filter(array_map('absint',explode(',',$raw)))); $rawDurations=is_array($_POST['durations']??null)?wp_unslash($_POST['durations']):[]; $durations=[]; foreach($rawDurations as $aid=>$seconds){$durations[absint($aid)]=absint($seconds);} $rawFocus=is_array($_POST['focus']??null)?wp_unslash($_POST['focus']):[]; $focus=[]; foreach($rawFocus as $aid=>$point){$aid=absint($aid);$focus[$aid]=['x'=>max(0,min(100,(int)($point['x']??50))),'y'=>max(0,min(100,(int)($point['y']??50)))];} $g=GalleryService::save($id,['name'=>wp_unslash($_POST['name']??''),'attachment_ids'=>$ids,'default_duration'=>absint($_POST['default_duration']??10),'transition_duration'=>absint($_POST['transition_duration']??1000),'durations'=>$durations,'focus'=>$focus]); wp_safe_redirect(GalleryAdmin::url(['view'=>'edit','gallery_id'=>$g['id'],'hmd_notice'=>'saved'])); exit; }
 public static function delete(): void { self::auth('delete'); $id=sanitize_text_field(wp_unslash($_GET['gallery_id']??'')); GalleryService::delete($id); wp_safe_redirect(GalleryAdmin::url(['hmd_notice'=>'deleted'])); exit; }
}
