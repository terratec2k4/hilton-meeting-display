<?php
namespace HMD\Modules\Templates;
defined('ABSPATH') || exit;
final class TemplateActions {
    public static function register(): void { foreach(['save','duplicate','toggle','delete','layout'] as $action)add_action('admin_post_hmd_template_'.$action,[self::class,$action]); }
    public static function save(): void {
        TemplateSecurity::authorize('save'); $id=sanitize_text_field(wp_unslash($_POST['template_id']??''));
        $data=['name'=>wp_unslash($_POST['name']??''),'status'=>wp_unslash($_POST['status']??'inactive'),'orientation'=>wp_unslash($_POST['orientation']??'landscape'),'width'=>$_POST['width']??1920,'height'=>$_POST['height']??1080,'theme'=>wp_unslash($_POST['theme']??'hilton')];
        $template=$id?TemplateService::update($id,$data):TemplateService::create($data);
        if(!$template){self::redirect('error');} wp_safe_redirect(TemplateAdmin::url('hmd-templates',['view'=>'edit','template_id'=>$template['id'],'hmd_notice'=>'saved'])); exit;
    }
    public static function duplicate(): void { TemplateSecurity::authorize('duplicate'); self::redirect(TemplateService::duplicate(self::id())?'duplicated':'error'); }
    public static function toggle(): void { TemplateSecurity::authorize('toggle'); self::redirect(TemplateService::toggle(self::id())?'status':'error'); }
    public static function delete(): void { TemplateSecurity::authorize('delete'); self::redirect(TemplateService::delete(self::id())?'deleted':'error'); }
    public static function layout(): void {
        TemplateSecurity::authorize('layout'); $id=self::id(); $raw=wp_unslash($_POST['layout']??''); $layout=json_decode($raw,true);
        if(!is_array($layout) || !TemplateService::saveLayout($id,$layout)){ wp_die(esc_html__('No se pudo guardar el layout.','hmd')); }
        wp_safe_redirect(TemplateAdmin::url('hmd-template-designer',['template_id'=>$id,'hmd_notice'=>'layout_saved'])); exit;
    }
    private static function id(): string { return sanitize_text_field(wp_unslash($_REQUEST['template_id']??'')); }
    private static function redirect(string $notice): void { wp_safe_redirect(TemplateAdmin::url('hmd-templates',['hmd_notice'=>$notice])); exit; }
}
