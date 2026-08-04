<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array $meeting */

$ssid = $meeting['wifi_ssid'] ?? '';
$password = $meeting['wifi_password'] ?? '';
$notes = $meeting['wifi_notes'] ?? '';
?>
<div class="hmd-smartqr hmd-smartqr--wifi">

    <h1><?php esc_html_e('WiFi Access', 'hmd'); ?></h1>

    <?php if ($ssid): ?>

        <table class="widefat striped">
            <tbody>
            <tr>
                <th><?php esc_html_e('Network', 'hmd'); ?></th>
                <td><strong><?php echo esc_html($ssid); ?></strong></td>
            </tr>
            <tr>
                <th><?php esc_html_e('Password', 'hmd'); ?></th>
                <td><code><?php echo esc_html($password); ?></code></td>
            </tr>
            </tbody>
        </table>

        <?php if ($notes): ?>
            <p class="description"><?php echo esc_html($notes); ?></p>
        <?php endif; ?>

    <?php else: ?>

        <div class="notice notice-warning inline">
            <p><?php esc_html_e('WiFi information has not been configured for this meeting.', 'hmd'); ?></p>
        </div>

    <?php endif; ?>

</div>
