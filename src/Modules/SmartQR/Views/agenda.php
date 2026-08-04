<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array $meeting */
?>
<div class="hmd-smartqr hmd-smartqr--agenda">
    <h1><?php esc_html_e('Event agenda','hmd'); ?></h1>

    <h2><?php echo esc_html($meeting['title'] ?? ''); ?></h2>

    <table class="widefat striped">
        <tbody>
        <tr>
            <th><?php esc_html_e('Company','hmd'); ?></th>
            <td><?php echo esc_html($meeting['company'] ?? '-'); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e('Room','hmd'); ?></th>
            <td><?php echo esc_html($meeting['room'] ?? '-'); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e('Schedule','hmd'); ?></th>
            <td>
                <?php
                echo esc_html(($meeting['start'] ?? '-') . ' - ' . ($meeting['end'] ?? '-'));
                ?>
            </td>
        </tr>
        </tbody>
    </table>

    <?php if (!empty($meeting['agenda']) && is_array($meeting['agenda'])): ?>
        <h3><?php esc_html_e('Sessions','hmd'); ?></h3>
        <ol>
            <?php foreach ($meeting['agenda'] as $item): ?>
                <li><?php echo esc_html($item); ?></li>
            <?php endforeach; ?>
        </ol>
    <?php else: ?>
        <p><?php esc_html_e('Detailed agenda will be available soon.','hmd'); ?></p>
    <?php endif; ?>
</div>
