<?php
namespace HMD\Modules\Weather;
defined('ABSPATH')||exit;
final class Module {
 public function register():void{add_action('wp_ajax_hmd_weather',[WeatherService::class,'ajax']);add_action('wp_ajax_nopriv_hmd_weather',[WeatherService::class,'ajax']);}
}
