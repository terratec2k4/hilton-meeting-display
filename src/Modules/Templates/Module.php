<?php
namespace HMD\Modules\Templates;
defined('ABSPATH') || exit;
final class Module {
    public function register(): void { TemplateAdmin::register(); TemplateActions::register(); }
}
