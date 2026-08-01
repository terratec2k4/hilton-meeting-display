<?php
namespace HMD\Modules\Templates\Designer;

defined('ABSPATH') || exit;

final class Editor {
    public static function data(): array {
        return [
            'selected' => null,
            'components' => []
        ];
    }
}
