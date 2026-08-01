<?php
namespace HMD\Modules\Templates;
defined('ABSPATH') || exit;
final class TemplateService {
    public static function all(): array { $items=TemplateRepository::all(); uasort($items,fn($a,$b)=>strcmp((string)($b['updated_at']??''),(string)($a['updated_at']??''))); return $items; }
    public static function find(string $id): ?array {
        $template=TemplateRepository::find($id);
        if(!$template)return null;
        return self::repairLegacyDirectory($template);
    }
    private static function repairLegacyDirectory(array $template): array {
        if(empty($template['layout']) || !is_array($template['layout']))return $template;
        $layout=$template['layout'];
        $components=(array)($layout['components']??[]);
        $needs=false;
        foreach($components as $c){
            if(($c['type']??'')!=='meeting_directory')continue;
            $p=(array)($c['properties']??[]);
            $required=['showDirectoryLogo','showDirectoryName','showDirectoryRoom','showDirectorySchedule','directoryLimit','directoryDuration','directoryPerPage','directoryPageDuration','directoryLogoSize','directoryNameSize','directoryRoomSize','directoryScheduleSize','directoryRowHeight','directoryRowGap','directoryColumnGap','directoryTextColor','directorySeparatorColor','directorySeparator','directoryNameAlign','directoryRoomAlign','directoryScheduleAlign'];
            foreach($required as $key){if(!array_key_exists($key,$p)){$needs=true;break;}}
            if($needs)break;
        }
        if(!$needs)return $template;
        $normalized=\HMD\Modules\Templates\Designer\Layout::normalize(
            $layout,
            (int)($template['width']??1920),
            (int)($template['height']??1080)
        );
        $template['layout']=$normalized;
        $template['updated_at']=current_time('mysql');
        TemplateRepository::put($template);
        return $template;
    }
    public static function create(array $input): array {
        $now=current_time('mysql');
        $template=self::normalize($input,['id'=>wp_generate_uuid4(),'created_at'=>$now,'layout'=>['version'=>1,'width'=>1920,'height'=>1080,'components'=>[]]]);
        $template['layout']['width']=$template['width']; $template['layout']['height']=$template['height'];
        TemplateRepository::put($template); return $template;
    }
    public static function update(string $id,array $input): ?array {
        $current=self::find($id); if(!$current)return null;
        $template=self::normalize($input,$current); $template['id']=$id; $template['created_at']=$current['created_at']??current_time('mysql');
        if(isset($template['layout'])&&is_array($template['layout'])){$template['layout']['width']=$template['width'];$template['layout']['height']=$template['height'];}
        TemplateRepository::put($template); return $template;
    }
    public static function duplicate(string $id): ?array {
        $source=self::find($id); if(!$source)return null;
        $sourceLayout=is_array($source['layout']??null)?$source['layout']:['version'=>1,'width'=>(int)($source['width']??1920),'height'=>(int)($source['height']??1080),'components'=>[]];
        $copyInput=$source; unset($copyInput['id'],$copyInput['created_at'],$copyInput['updated_at'],$copyInput['layout']);
        $copyInput['name']=($source['name']??__('Template','hmd')).' '.__('Copy','hmd');$copyInput['status']='inactive';
        $copy=self::create($copyInput);
        $copy['layout']=\HMD\Modules\Templates\Designer\Layout::normalize(
            json_decode(wp_json_encode($sourceLayout),true)?:[],
            (int)($copy['width']??1920),
            (int)($copy['height']??1080)
        );
        $copy['updated_at']=current_time('mysql');TemplateRepository::put($copy);return $copy;
    }
    public static function toggle(string $id): ?array { $current=self::find($id); if(!$current)return null; return self::update($id,['status'=>($current['status']??'inactive')==='active'?'inactive':'active']); }
    public static function delete(string $id): bool { return TemplateRepository::delete($id); }

    public static function saveLayout(string $id,array $layout): ?array {
        $current=self::find($id); if(!$current)return null;
        $current['layout']=\HMD\Modules\Templates\Designer\Layout::normalize($layout,(int)($current['width']??1920),(int)($current['height']??1080));
        $current['updated_at']=current_time('mysql'); TemplateRepository::put($current); return $current;
    }

    private static function normalize(array $input,array $base=[]): array {
        $status=isset($input['status'])?sanitize_key((string)$input['status']):($base['status']??'inactive'); if(!in_array($status,['active','inactive'],true))$status='inactive';
        $orientation=isset($input['orientation'])?sanitize_key((string)$input['orientation']):($base['orientation']??'landscape'); if(!in_array($orientation,['landscape','portrait'],true))$orientation='landscape';
        $name=sanitize_text_field((string)($input['name']??($base['name']??__('Untitled template','hmd')))); if($name==='')$name=__('Untitled template','hmd');
        $width=$orientation==='portrait'?1080:1920;$height=$orientation==='portrait'?1920:1080; return array_merge($base,['name'=>$name,'status'=>$status,'orientation'=>$orientation,'width'=>$width,'height'=>$height,'theme'=>sanitize_key((string)($input['theme']??($base['theme']??'hilton'))),'updated_at'=>current_time('mysql')]);
    }
}
