<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR;

defined('ABSPATH') || exit;

final class SmartQRAdmin
{
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
    }

    public static function menu(): void
    {
        add_submenu_page(
            'hmd',
            __('Smart QR', 'hmd'),
            __('Smart QR', 'hmd'),
            'manage_options',
            'hmd-smart-qr',
            [self::class, 'render']
        );
    }

    public static function render(): void
    {
        ?>
        <div class="wrap">
            <h1>Smart QR Engine</h1>

            <p>Primer módulo del sistema Smart QR.</p>

            <table class="widefat striped">
                <thead>
                <tr>
                    <th>Meeting ID</th>
                    <th>Título</th>
                    <th>Estado</th>
                    <th>Privacidad</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td colspan="4">
                        La integración con Meetings estará disponible en la siguiente entrega.
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
        <?php
    }
}
