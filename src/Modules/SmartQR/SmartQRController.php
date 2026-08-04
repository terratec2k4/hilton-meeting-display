<?php
declare(strict_types=1);

namespace HMD\Modules\SmartQR;

use HMD\Modules\SmartQR\Application\SmartQRService;

defined('ABSPATH') || exit;

final class SmartQRController
{
    public function __construct(
        private readonly SmartQRService $service = new SmartQRService()
    ) {}

    public function render(string $token): void
    {
        $repository = new SmartQRRepository();
        $qr = $repository->findByToken($token);

        if (!$qr) {
            wp_die(__('Invalid QR code.', 'hmd'));
        }

        /**
         * TODO:
         * Replace this placeholder with MeetingService integration.
         */
        $meeting = [
            'title' => $qr->title,
        ];

        $stage = $this->service->resolveStage(
            new \DateTimeImmutable('-1 hour', wp_timezone()),
            new \DateTimeImmutable('+1 hour', wp_timezone())
        );

        $view = plugin_dir_path(__FILE__) . 'Views/' . $this->service->pageForStage($stage);

        $qrToken = $qr->token;

        if (file_exists($view)) {
            require $view;
            return;
        }

        wp_die(__('Smart QR view not found.', 'hmd'));
    }
}
