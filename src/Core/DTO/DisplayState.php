<?php
declare(strict_types=1);

namespace HMD\Core\DTO;

/**
 * DisplayState DTO
 * BUILD-0.9.5.6
 */
final class DisplayState
{
    public function __construct(
        public readonly string $uid,
        public readonly ?int $meetingId,
        public readonly ?int $templateId,
        public readonly int $version = 1,
        public readonly ?string $updatedAt = null,
        public readonly bool $refresh = true,
    ) {
    }

    public function toArray(): array
    {
        return [
            'uid' => $this->uid,
            'meeting_id' => $this->meetingId,
            'template_id' => $this->templateId,
            'version' => $this->version,
            'updated_at' => $this->updatedAt,
            'refresh' => $this->refresh,
        ];
    }
}
