<?php
namespace HMD\Modules\Assignments;
defined('ABSPATH')||exit;
final class Module { public static function register():void{AssignmentMigration::run();AssignmentAdmin::register();} }
