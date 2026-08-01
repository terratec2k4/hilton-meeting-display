<?php
namespace HMD\Modules\Rooms;

defined('ABSPATH') || exit;

final class RoomService
{
    public function validate(array $data): array
    {
        return [
            'name' => sanitize_text_field($data['name'] ?? ''),
            'location' => sanitize_text_field($data['location'] ?? ''),
            'status' => sanitize_text_field($data['status'] ?? 'active'),
        ];
    }
}
