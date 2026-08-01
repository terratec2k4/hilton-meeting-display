<?php
namespace HMD\Modules\Displays;

defined('ABSPATH') || exit;

final class DisplayService
{
    public function validate(array $data): array
    {
        return [
            'name' => sanitize_text_field($data['name'] ?? ''),
            'room_id' => absint($data['room_id'] ?? 0),
            'orientation' => sanitize_text_field($data['orientation'] ?? 'horizontal'),
            'resolution' => sanitize_text_field($data['resolution'] ?? '1920x1080'),
            'template_id' => sanitize_text_field($data['template_id'] ?? ''),
            'display_type' => in_array(($data['display_type'] ?? 'room'), ['room','totem'], true) ? $data['display_type'] : 'room',
            'status' => sanitize_text_field($data['status'] ?? 'active'),
        ];
    }
}
