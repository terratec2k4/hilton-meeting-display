<?php
namespace HMD\Modules\Galleries;
defined('ABSPATH') || exit;
final class GalleryService {
    public static function all(): array { $a=GalleryRepository::all(); uasort($a,fn($x,$y)=>strcmp((string)($y['updated_at']??''),(string)($x['updated_at']??''))); return $a; }
    public static function find(string $id): ?array { return GalleryRepository::find($id); }
    public static function save(string $id,array $input): array {
        $old=$id?self::find($id):null; $now=current_time('mysql'); $ids=[];
        foreach(($input['attachment_ids']??[]) as $aid){$aid=absint($aid); if($aid&&wp_attachment_is_image($aid)&&!in_array($aid,$ids,true))$ids[]=$aid;}
        $default_duration=max(2,min(3600,absint($input['default_duration']??($old['default_duration']??10))));
        $transition_duration=max(0,min(10000,absint($input['transition_duration']??($old['transition_duration']??1000))));
        $raw_durations=is_array($input['durations']??null)?$input['durations']:[]; $raw_focus=is_array($input['focus']??null)?$input['focus']:[];
        $durations=[]; $focus=[];
        foreach($ids as $aid){ $v=isset($raw_durations[$aid])?absint($raw_durations[$aid]):0; if($v>0)$durations[(string)$aid]=max(2,min(3600,$v)); $fx=max(0,min(100,(int)($raw_focus[$aid]['x']??50))); $fy=max(0,min(100,(int)($raw_focus[$aid]['y']??50))); $focus[(string)$aid]=['x'=>$fx,'y'=>$fy]; }
        $g=['id'=>$old['id']??wp_generate_uuid4(),'name'=>sanitize_text_field((string)($input['name']??''))?:__('Galería sin nombre','hmd'),'attachment_ids'=>$ids,'default_duration'=>$default_duration,'transition_duration'=>$transition_duration,'durations'=>$durations,'focus'=>$focus,'created_at'=>$old['created_at']??$now,'updated_at'=>$now];
        GalleryRepository::put($g); return $g;
    }
    public static function delete(string $id): bool { return GalleryRepository::delete($id); }
    public static function options(): array { $out=[]; foreach(self::all() as $g)$out[(string)$g['id']]=(string)($g['name']??'Galería'); return $out; }
    public static function images(string $id): array { $g=self::find($id); if(!$g)return []; $out=[]; $default=max(2,absint($g['default_duration']??10)); $durations=is_array($g['durations']??null)?$g['durations']:[]; $focus=is_array($g['focus']??null)?$g['focus']:[]; foreach(($g['attachment_ids']??[]) as $aid){$url=wp_get_attachment_image_url((int)$aid,'full'); if($url){$custom=absint($durations[(string)$aid]??0);$fp=is_array($focus[(string)$aid]??null)?$focus[(string)$aid]:['x'=>50,'y'=>50];$out[]=['id'=>(int)$aid,'url'=>$url,'alt'=>(string)get_post_meta((int)$aid,'_wp_attachment_image_alt',true),'duration'=>$custom>0?$custom:$default,'custom_duration'=>$custom,'focus_x'=>max(0,min(100,(int)($fp['x']??50))),'focus_y'=>max(0,min(100,(int)($fp['y']??50)))];}} return $out; }
    public static function playback(string $id): array { $g=self::find($id); if(!$g)return ['images'=>[],'default_duration'=>10,'transition_duration'=>1000]; return ['images'=>self::images($id),'default_duration'=>max(2,absint($g['default_duration']??10)),'transition_duration'=>max(0,absint($g['transition_duration']??1000))]; }
}
