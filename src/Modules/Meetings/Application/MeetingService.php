<?php
declare(strict_types=1);

namespace HMD\Modules\Meetings\Application;

use HMD\Modules\Meetings\MeetingRepository;
use HMD\Modules\SmartQR\SmartQRRepository;

final class MeetingService
{
    private SmartQRRepository $smartQR;

    public function __construct()
    {
        $this->smartQR = new SmartQRRepository();
    }

    public function getAllRaw(): array
    {
        return MeetingRepository::all();
    }

    public function findRaw(int $id): ?array
    {
        return MeetingRepository::find($id);
    }

    public function getSmartQR(int $meetingId): ?object
    {
        return $this->smartQR->findByMeetingId($meetingId);
    }

    public function createSmartQR(int $meetingId): ?object
    {
        $qr = $this->smartQR->findByMeetingId($meetingId);

        if ($qr) {
            return $qr;
        }

        $meeting = MeetingRepository::find($meetingId);

        if (!$meeting) {
            return null;
        }

        $this->smartQR->create(
            $meetingId,
            (string)($meeting['name'] ?? ''),
            (string)($meeting['privacy_level'] ?? 'public')
        );

        return $this->smartQR->findByMeetingId($meetingId);
    }

    public function regenerateSmartQR(int $meetingId): ?object
    {
        $qr = $this->smartQR->findByMeetingId($meetingId);

        if ($qr) {
            $this->smartQR->setStatus((int)$qr->id, 'inactive');
        }

        $meeting = MeetingRepository::find($meetingId);

        if (!$meeting) {
            return null;
        }

        $this->smartQR->create(
            $meetingId,
            (string)($meeting['name'] ?? ''),
            (string)($meeting['privacy_level'] ?? 'public')
        );

        return $this->smartQR->findByMeetingId($meetingId);
    }
}
