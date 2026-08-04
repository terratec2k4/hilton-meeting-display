<?php
declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var array $meeting */

$service = $meeting['meal_service'] ?? __('Lunch','hmd');
$time = $meeting['meal_time'] ?? '';
$items = $meeting['menu_items'] ?? [];
$allergens = $meeting['allergens_notice'] ?? '';
?>
<div class="hmd-smartqr hmd-smartqr--menu">

<h1><?php echo esc_html($service); ?></h1>

<?php if ($time): ?>
<p><strong><?php esc_html_e('Service time','hmd'); ?>:</strong> <?php echo esc_html($time); ?></p>
<?php endif; ?>

<?php if (is_array($items) && $items): ?>
<ul class="hmd-smartqr__menu">
<?php foreach($items as $item): ?>
<li><?php echo esc_html($item); ?></li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p><?php esc_html_e('The menu will be published shortly.','hmd'); ?></p>
<?php endif; ?>

<?php if($allergens): ?>
<div class="notice notice-warning inline">
<p><?php echo esc_html($allergens); ?></p>
</div>
<?php endif; ?>

</div>
