<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array $meeting */

$room = $meeting['room'] ?? '';
$floor = $meeting['floor'] ?? '';
$mapUrl = $meeting['map_url'] ?? '';
?>
<div class="hmd-smartqr hmd-smartqr--map">

    <h1><?php esc_html_e('How to get to your meeting room', 'hmd'); ?></h1>

    <p>
        <strong><?php esc_html_e('Room', 'hmd'); ?>:</strong>
        <?php echo esc_html($room ?: '-'); ?>
    </p>

    <?php if ($floor): ?>
        <p>
            <strong><?php esc_html_e('Floor', 'hmd'); ?>:</strong>
            <?php echo esc_html($floor); ?>
        </p>
    <?php endif; ?>

    <?php if ($mapUrl): ?>
        <div class="hmd-smartqr__map">
            <img
                src="<?php echo esc_url($mapUrl); ?>"
                alt="<?php esc_attr_e('Hotel map', 'hmd'); ?>"
                style="max-width:100%;height:auto;">
        </div>
    <?php else: ?>
        <div class="notice notice-info inline">
            <p><?php esc_html_e('A map has not yet been assigned to this room.', 'hmd'); ?></p>
        </div>
    <?php endif; ?>

    <p class="description">
        <?php esc_html_e('The interactive wayfinding module will be integrated in a later build.', 'hmd'); ?>
    </p>

</div>
