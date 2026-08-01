<?php
namespace HMD\Modules\Galleries;
defined('ABSPATH') || exit;
final class GalleryRepository {
    private const OPTION_KEY='hmd_galleries';
    public static function all(): array { $v=get_option(self::OPTION_KEY,[]); return is_array($v)?$v:[]; }
    public static function find(string $id): ?array { $all=self::all(); return isset($all[$id])&&is_array($all[$id])?$all[$id]:null; }
    public static function put(array $g): void { $all=self::all(); $all[(string)$g['id']]=$g; update_option(self::OPTION_KEY,$all,false); }
    public static function delete(string $id): bool { $all=self::all(); if(!isset($all[$id]))return false; unset($all[$id]); update_option(self::OPTION_KEY,$all,false); return true; }
}
