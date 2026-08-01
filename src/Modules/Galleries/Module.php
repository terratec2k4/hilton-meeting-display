<?php
namespace HMD\Modules\Galleries;
defined('ABSPATH') || exit;
final class Module { public function register(): void { GalleryAdmin::register(); GalleryActions::register(); } }
