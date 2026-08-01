<?php
namespace HMD\Modules\Meetings;
defined('ABSPATH')||exit;
final class Module { public static function register(): void { MeetingMigration::run(); MeetingAdmin::register(); } }
