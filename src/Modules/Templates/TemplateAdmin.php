<?php
namespace HMD\Modules\Templates;
defined('ABSPATH') || exit;
final class TemplateAdmin {
    public static function register(): void { add_action('admin_menu',[self::class,'menu']); add_action('admin_enqueue_scripts',[self::class,'assets']); }
    public static function menu(): void {
        add_submenu_page('hmd-dashboard','Templates','Templates',TemplateSecurity::CAPABILITY,'hmd-templates',[self::class,'render']);
        add_submenu_page(null,'Template Designer','Template Designer',TemplateSecurity::CAPABILITY,'hmd-template-designer',[self::class,'renderDesigner']);
        add_submenu_page(null,'Template Preview','Template Preview',TemplateSecurity::CAPABILITY,'hmd-template-preview',[self::class,'renderPreview']);
    }
    public static function assets(string $hook): void {
        if (strpos($hook,'hmd-templates') === false && strpos($hook,'hmd-template-designer') === false && strpos($hook,'hmd-template-preview') === false) return;
        wp_enqueue_style('hmd-templates-admin', plugins_url('src/Modules/Templates/Assets/admin.css', HMD_PLUGIN_FILE), [], HMD_VERSION);
        if (strpos($hook,'hmd-template-designer') !== false) { wp_enqueue_style('hmd-template-designer', plugins_url('src/Modules/Templates/Designer/Assets/designer.css', HMD_PLUGIN_FILE), ['hmd-templates-admin'], HMD_VERSION); wp_enqueue_media(); wp_enqueue_script('hmd-template-designer', plugins_url('src/Modules/Templates/Designer/Assets/designer.js', HMD_PLUGIN_FILE), [], HMD_VERSION, true); wp_localize_script('hmd-template-designer','HMDDesignerData',['galleries'=>\HMD\Modules\Galleries\GalleryService::options()]); } if (strpos($hook,'hmd-template-preview') !== false) { wp_enqueue_script('hmd-template-preview', plugins_url('src/Modules/Templates/Assets/preview.js', HMD_PLUGIN_FILE), [], HMD_VERSION, true); }
    }
    public static function render(): void {
        if (!current_user_can(TemplateSecurity::CAPABILITY)) return;
        $mode = sanitize_key($_GET['view'] ?? 'list');
        if ($mode === 'edit' || $mode === 'new') { self::renderForm(); return; }
        $templates = TemplateService::all();
        include __DIR__ . '/Views/list.php';
    }
    private static function renderForm(): void {
        $id = sanitize_text_field(wp_unslash($_GET['template_id'] ?? ''));
        $template = $id ? TemplateService::find($id) : null;
        if ($id && !$template) { self::notFound(); return; }
        include __DIR__ . '/Views/edit.php';
    }
    public static function renderDesigner(): void {
        if (!current_user_can(TemplateSecurity::CAPABILITY)) return;
        $id = sanitize_text_field(wp_unslash($_GET['template_id'] ?? '')); $template = $id ? TemplateService::find($id) : null;
        if (!$template) { self::notFound(); return; } include __DIR__ . '/Views/designer.php';
    }
    public static function renderPreview(): void {
        if (!current_user_can(TemplateSecurity::CAPABILITY)) return;
        $id = sanitize_text_field(wp_unslash($_GET['template_id'] ?? ''));
        $template = $id ? TemplateService::find($id) : null;
        if (!$template) { self::notFound(); return; }
        include __DIR__ . '/Views/preview.php';
    }
    public static function url(string $page, array $args=[]): string { return add_query_arg(array_merge(['page'=>$page],$args),admin_url('admin.php')); }
    private static function notFound(): void { echo '<div class="wrap hmd-admin"><div class="notice notice-error"><p>Template no encontrado.</p></div><p><a href="'.esc_url(self::url('hmd-templates')).'">← Volver a Templates</a></p></div>'; }
}
