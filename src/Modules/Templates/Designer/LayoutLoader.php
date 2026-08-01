<?php
namespace HMD\Modules\Templates\Designer;

defined('ABSPATH') || exit;

final class LayoutLoader {

    public static function load(int $template_id): array {

        return [
            'template_id' => $template_id,
            'canvas' => [
                'width' => 1920,
                'height' => 1080
            ],
            'components' => [
                [
                    'type' => 'text',
                    'x' => 100,
                    'y' => 100,
                    'properties' => [
                        'text' => 'Hilton Premium Meeting Room'
                    ]
                ]
            ]
        ];

    }
}
