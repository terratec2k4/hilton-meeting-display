<?php
namespace HMD\Modules\Galleries;
defined('ABSPATH') || exit;
final class GalleryAdmin {
    public static function register(): void { add_action('admin_menu',[self::class,'menu']); add_action('admin_enqueue_scripts',[self::class,'assets']); }
    public static function menu(): void { add_submenu_page('hmd-dashboard','Galerías','Galerías','manage_options','hmd-galleries',[self::class,'render']); }
    public static function assets(string $hook): void { $page=sanitize_key($_GET['page']??''); if(strpos($hook,'hmd-galleries')===false && $page!=='hmd-galleries')return; wp_enqueue_media(); $css=__DIR__.'/Assets/admin.css'; $js=__DIR__.'/Assets/admin.js'; $cssv=is_file($css)?(string)filemtime($css):HMD_VERSION; $jsv=is_file($js)?(string)filemtime($js):HMD_VERSION; wp_enqueue_style('hmd-galleries',plugins_url('src/Modules/Galleries/Assets/admin.css',HMD_PLUGIN_FILE),[],$cssv); wp_enqueue_script('jquery-ui-sortable'); wp_enqueue_script('hmd-galleries',plugins_url('src/Modules/Galleries/Assets/admin.js',HMD_PLUGIN_FILE),['jquery','jquery-ui-sortable'],$jsv,true); }
    public static function render(): void { if(!current_user_can('manage_options'))return; $view=sanitize_key($_GET['view']??'list'); if(in_array($view,['new','edit'],true)){ $id=sanitize_text_field(wp_unslash($_GET['gallery_id']??'')); $gallery=$id?GalleryService::find($id):null; include __DIR__.'/Views/edit.php'; return;} $galleries=GalleryService::all(); include __DIR__.'/Views/list.php'; }
    public static function url(array $args=[]): string { return add_query_arg(array_merge(['page'=>'hmd-galleries'],$args),admin_url('admin.php')); }
}
