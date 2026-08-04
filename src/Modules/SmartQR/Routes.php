<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR;

defined('ABSPATH') || exit;

final class Routes
{
    public static function register(): void
    {
        add_action('init', [self::class, 'rewriteRules']);
        add_filter('query_vars', [self::class, 'queryVars']);
        add_action('template_redirect', [self::class, 'dispatch']);
    }

    public static function rewriteRules(): void
    {
        add_rewrite_rule(
            '^smartqr/([A-Za-z0-9]+)/?$',
            'index.php?hmd_smartqr=$matches[1]',
            'top'
        );
    }

    public static function queryVars(array $vars): array
    {
        $vars[] = 'hmd_smartqr';
        return $vars;
    }

    public static function dispatch(): void
    {
        $token = get_query_var('hmd_smartqr');

        if (empty($token)) {
            return;
        }

        (new SmartQRController())->render((string)$token);
        exit;
    }
}
