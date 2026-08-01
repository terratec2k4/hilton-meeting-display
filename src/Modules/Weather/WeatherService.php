<?php
namespace HMD\Modules\Weather;
defined('ABSPATH')||exit;
final class WeatherService {
 public static function data(bool $force=false):array{
  $key='hmd_weather_live_v1';if(!$force){$cached=get_transient($key);if(is_array($cached))return $cached;}
  $lat=(float)apply_filters('hmd_weather_latitude',41.3874);$lon=(float)apply_filters('hmd_weather_longitude',2.1686);
  $url=add_query_arg(['latitude'=>$lat,'longitude'=>$lon,'current'=>'temperature_2m,weather_code','daily'=>'temperature_2m_max,temperature_2m_min','timezone'=>'Europe/Madrid','forecast_days'=>1],'https://api.open-meteo.com/v1/forecast');
  $r=wp_remote_get($url,['timeout'=>8]);if(is_wp_error($r))return['ok'=>false];
  $j=json_decode(wp_remote_retrieve_body($r),true);if(!is_array($j)||!isset($j['current']['temperature_2m']))return['ok'=>false];
  $code=(int)($j['current']['weather_code']??0);$d=['ok'=>true,'temperature'=>round((float)$j['current']['temperature_2m']),'min'=>round((float)($j['daily']['temperature_2m_min'][0]??0)),'max'=>round((float)($j['daily']['temperature_2m_max'][0]??0)),'code'=>$code,'icon'=>self::icon($code),'label'=>self::label($code),'updated_at'=>current_time('mysql')];set_transient($key,$d,5*MINUTE_IN_SECONDS);return$d;
 }
 private static function icon(int $c):string{if($c===0)return'☀';if(in_array($c,[1,2],true))return'🌤';if($c===3)return'☁';if(in_array($c,[45,48],true))return'🌫';if(($c>=51&&$c<=67)||($c>=80&&$c<=82))return'🌧';if(($c>=71&&$c<=77)||($c>=85&&$c<=86))return'❄';if($c>=95)return'⛈';return'🌤';}
 private static function label(int $c):string{if($c===0)return'Despejado';if(in_array($c,[1,2],true))return'Parcialmente nuboso';if($c===3)return'Nublado';if(in_array($c,[45,48],true))return'Niebla';if(($c>=51&&$c<=67)||($c>=80&&$c<=82))return'Lluvia';if(($c>=71&&$c<=77)||($c>=85&&$c<=86))return'Nieve';if($c>=95)return'Tormenta';return'Tiempo variable';}
 public static function ajax():void{
  nocache_headers();
  $data=self::data(isset($_GET['force'])&&$_GET['force']==='1');
  $data['_diagnostic']=[
    'server_time'=>current_time('mysql'),
    'timezone'=>wp_timezone_string(),
    'hotel_timezone'=>(string)apply_filters('hmd_hotel_timezone','Europe/Madrid'),
    'ajax_reached'=>true
  ];
  wp_send_json($data);
 }
}
