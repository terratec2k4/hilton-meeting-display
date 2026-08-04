<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array $meeting */

$surveyUrl = $meeting['survey_url'] ?? '';
$contact = $meeting['contact_email'] ?? '';
?>
<div class="hmd-smartqr hmd-smartqr--survey">

    <h1><?php esc_html_e('Thank you for attending', 'hmd'); ?></h1>

    <p><?php esc_html_e('Your opinion helps us improve future events.', 'hmd'); ?></p>

    <?php if ($surveyUrl): ?>
        <p>
            <a class="button button-primary"
               href="<?php echo esc_url($surveyUrl); ?>"
               target="_blank" rel="noopener">
                <?php esc_html_e('Complete survey', 'hmd'); ?>
            </a>
        </p>
    <?php else: ?>
        <div class="notice notice-info inline">
            <p><?php esc_html_e('The satisfaction survey is not yet available.', 'hmd'); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($contact): ?>
        <p>
            <strong><?php esc_html_e('Event contact:', 'hmd'); ?></strong>
            <a href="mailto:<?php echo esc_attr($contact); ?>">
                <?php echo esc_html($contact); ?>
            </a>
        </p>
    <?php endif; ?>

</div>
