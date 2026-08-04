<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR;

defined('ABSPATH') || exit;

final class SmartQRRepository
{
    public function __construct(
        private ?\wpdb $db = null
    ) {
        global $wpdb;
        $this->db ??= $wpdb;
    }

    private function table(): string
    {
        return $this->db->prefix . 'hmd_smart_qr';
    }

    public function create(
        int $meetingId,
        string $title,
        string $privacy = 'public'
    ): int|false
    {
        $result = $this->db->insert(
            $this->table(),
            [
                'meeting_id'     => $meetingId,
                'token'          => wp_generate_password(32, false, false),
                'title'          => $title,
                'status'         => 'active',
                'privacy_level'  => $privacy,
            ],
            ['%d','%s','%s','%s','%s']
        );

        return $result ? (int)$this->db->insert_id : false;
    }
public function findByMeetingId(int $meetingId): ?object
{
    return $this->db->get_row(
        $this->db->prepare(
            "SELECT *
             FROM {$this->table()}
             WHERE meeting_id = %d
               AND status = 'active'
             ORDER BY id DESC
             LIMIT 1",
            $meetingId
        )
    );
}

    public function findByToken(string $token): ?object
    {
        return $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table()} WHERE token=%s LIMIT 1",
                $token
            )
        );
    }

    public function updatePrivacy(int $id, string $level): bool
    {
        return (bool)$this->db->update(
            $this->table(),
            ['privacy_level' => $level],
            ['id' => $id],
            ['%s'],
            ['%d']
        );
    }

    public function setStatus(int $id, string $status): bool
    {
        return (bool)$this->db->update(
            $this->table(),
            ['status' => $status],
            ['id' => $id],
            ['%s'],
            ['%d']
        );
    }
}
