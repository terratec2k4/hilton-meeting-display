<?php
namespace HMD\Modules\Displays;

defined('ABSPATH') || exit;

final class DisplayRepository
{
    private function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'hmd_displays';
    }

    public function generateUid(): string
    {
        return 'HMD-' . strtoupper(wp_generate_password(8, false, false));
    }

    public function create(array $data)
    {
        global $wpdb;

        return $wpdb->insert(
            $this->table(),
            [
                'uuid'        => wp_generate_uuid4(),
                'uid'         => sanitize_text_field($data['uid'] ?? $this->generateUid()),
                'name'        => sanitize_text_field($data['name'] ?? ''),
                'room_id'     => absint($data['room_id'] ?? 0),
                'orientation' => sanitize_text_field($data['orientation'] ?? 'horizontal'),
                'resolution'  => sanitize_text_field($data['resolution'] ?? '1920x1080'),
                'template_id' => sanitize_text_field($data['template_id'] ?? ''),
                'display_type' => in_array(($data['display_type'] ?? 'room'), ['room','totem'], true) ? $data['display_type'] : 'room',
                'status'      => sanitize_text_field($data['status'] ?? 'active'),
            ]
        );
    }

    public function getAll(): array
    {
        global $wpdb;

        return $wpdb->get_results(
            "SELECT * FROM {$this->table()} ORDER BY id DESC",
            ARRAY_A
        ) ?: [];
    }

    public function getById(int $id): array
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$this->table()} WHERE id=%d", $id),
            ARRAY_A
        ) ?: [];
    }

    public function getByUid(string $uid): array
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table()} WHERE uid=%s", sanitize_text_field($uid)), ARRAY_A) ?: [];
    }

    public function update(int $id, array $data): bool
    {
        global $wpdb;

        return (bool) $wpdb->update(
            $this->table(),
            [
                'name'        => sanitize_text_field($data['name'] ?? ''),
                'room_id'     => absint($data['room_id'] ?? 0),
                'orientation' => sanitize_text_field($data['orientation'] ?? 'horizontal'),
                'resolution'  => sanitize_text_field($data['resolution'] ?? '1920x1080'),
                'template_id' => sanitize_text_field($data['template_id'] ?? ''),
                'display_type' => in_array(($data['display_type'] ?? 'room'), ['room','totem'], true) ? $data['display_type'] : 'room',
                'status'      => sanitize_text_field($data['status'] ?? 'active'),
            ],
            [
                'id' => $id
            ]
        );
    }

    public function delete(int $id): bool
    {
        global $wpdb;

        return (bool) $wpdb->delete(
            $this->table(),
            ['id' => $id]
        );
    }
}
