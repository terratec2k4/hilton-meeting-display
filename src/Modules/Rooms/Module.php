<?php
namespace HMD\Modules\Rooms;

defined('ABSPATH') || exit;

final class Module {
    public static function register(): void {
        RoomAdmin::register();
    }
}
