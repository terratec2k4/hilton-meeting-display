<?php
namespace HMD\Modules\Templates;

defined('ABSPATH') || exit;

final class TemplateSecurity {
    public const CAPABILITY = 'manage_options';
    public static function authorize(string $action): void {
        if (!current_user_can(self::CAPABILITY)) wp_die(esc_html__('You are not allowed to manage templates.', 'hmd'));
        check_admin_referer('hmd_template_' . $action);
    }
}
