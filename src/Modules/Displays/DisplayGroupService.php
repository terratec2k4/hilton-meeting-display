<?php
namespace HMD\Modules\Displays;
defined('ABSPATH') || exit;

final class DisplayGroupService {
    private const OPTION='hmd_display_groups_v1';
    public static function all():array{$v=get_option(self::OPTION,[]);return is_array($v)?array_values($v):[];}
    public static function map():array{$out=[];foreach(self::all() as $g)$out[(string)$g['id']]=$g;return $out;}
    public static function save(string $id,string $name,array $displayIds):string{
        $groups=self::all();$id=sanitize_key($id);if($id==='')$id='group_'.substr(md5(wp_generate_uuid4()),0,8);
        $name=sanitize_text_field($name);$ids=array_values(array_unique(array_filter(array_map('absint',$displayIds))));
        $found=false;foreach($groups as &$g){if((string)$g['id']===$id){$g=['id'=>$id,'name'=>$name,'display_ids'=>$ids];$found=true;break;}}unset($g);
        if(!$found)$groups[]=['id'=>$id,'name'=>$name,'display_ids'=>$ids];
        update_option(self::OPTION,$groups,false);return $id;
    }
    public static function delete(string $id):void{$id=sanitize_key($id);$groups=array_values(array_filter(self::all(),fn($g)=>(string)$g['id']!==$id));update_option(self::OPTION,$groups,false);}
    public static function groupsForDisplay(int $displayId):array{$out=[];foreach(self::all() as $g)if(in_array($displayId,array_map('intval',$g['display_ids']??[]),true))$out[]=$g;return $out;}
}