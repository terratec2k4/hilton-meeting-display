<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR\Application;

use HMD\Modules\SmartQR\SmartQRRepository;

defined('ABSPATH') || exit;

final class SmartQRService
{
    public function __construct(
        private readonly SmartQRRepository $repository = new SmartQRRepository()
    ) {}

    public function createForMeeting(int $meetingId, string $title): int|false
    {
        $existing = $this->repository->findByMeetingId($meetingId);

        if ($existing) {
            return (int)$existing->id;
        }

        return $this->repository->create($meetingId, $title);
    }

    public function resolveStage(\DateTimeInterface $start, \DateTimeInterface $end): string
    {
        $now = new \DateTimeImmutable('now', wp_timezone());

        if ($now < $start) {
            return 'welcome';
        }

        if ($now >= $start && $now <= $end) {
            return 'agenda';
        }

        return 'survey';
    }

    public function pageForStage(string $stage): string
    {
        return match ($stage) {
            'welcome' => 'welcome.php',
            'agenda'  => 'agenda.php',
            'wifi'    => 'wifi.php',
            'menu'    => 'menu.php',
            'survey'  => 'survey.php',
            default   => 'welcome.php',
        };
    }
}
