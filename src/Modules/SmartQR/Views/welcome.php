<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array $meeting */
/** @var string $qrToken */
?>
<div class="hmd-smartqr hmd-smartqr--welcome">
    <h1><?php echo esc_html($meeting['title'] ?? __('Welcome','hmd')); ?></h1>

    <p><?php esc_html_e('Welcome to your event at Hilton Barcelona.','hmd'); ?></p>

    <ul class="hmd-smartqr__info">
        <li><strong><?php esc_html_e('Room','hmd'); ?>:</strong>
            <?php echo esc_html($meeting['room'] ?? '-'); ?>
        </li>
        <li><strong><?php esc_html_e('Start','hmd'); ?>:</strong>
            <?php echo esc_html($meeting['start'] ?? '-'); ?>
        </li>
    </ul>

    <div class="hmd-smartqr__actions">
        <a class="button button-primary"
           href="<?php echo esc_url(add_query_arg('stage','agenda')); ?>">
            <?php esc_html_e('View agenda','hmd'); ?>
        </a>
    </div>

    <small>QR Token: <?php echo esc_html($qrToken ?? ''); ?></small>
</div>
