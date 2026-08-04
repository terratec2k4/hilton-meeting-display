<?php
/*
Plugin Name: HMDisplay
Version: 0.9.42.3
*/
defined('ABSPATH') || exit;

define('HMD_VERSION', '0.9.42.3');
add_action('send_headers', static function (): void {
    if (empty($_GET['hmd_preview']) || !is_user_logged_in() || !current_user_can('manage_options')) return;
    header_remove('X-Frame-Options');
});

define('HMD_PLUGIN_FILE', __FILE__);

require_once __DIR__ . '/src/Core/Autoloader.php';
HMD\Core\Autoloader::register();

HMD\Core\Bootstrap::init();

register_activation_hook(__FILE__, function () {
    \HMD\Modules\Renderer\PublicRenderer::rewrite();

    if (class_exists(\HMD\Modules\SmartQR\Routes::class)) {
        \HMD\Modules\SmartQR\Routes::rewriteRules();
    }

    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});
