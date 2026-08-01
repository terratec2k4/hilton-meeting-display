<?php
namespace HMD\Modules\Templates\Designer;
defined('ABSPATH') || exit;
final class Layout {
    public static function empty(int $width=1920,int $height=1080): array { return ['version'=>1,'width'=>max(1,$width),'height'=>max(1,$height),'components'=>[]]; }
    public static function normalize(array $layout,int $width,int $height): array {
        $out=self::empty($width,$height); $out['version']=max(1,absint($layout['version']??1));
        foreach(($layout['components']??[]) as $component){ if(!is_array($component))continue; $clean=ComponentManager::sanitize($component,$width,$height); if($clean)$out['components'][]=$clean; }
        return $out;
    }
}
