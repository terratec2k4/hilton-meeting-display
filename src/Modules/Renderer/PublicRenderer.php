<?php
namespace HMD\Modules\Renderer;
defined('ABSPATH') || exit;

final class PublicRenderer {
    public static function register(): void {
        add_action('init', [self::class,'rewrite']);
        add_filter('query_vars', [self::class,'vars']);
        add_action('template_redirect', [self::class,'route']);
        add_action('wp_ajax_hmd_display_state', [self::class,'stateAjax']);
        add_action('wp_ajax_nopriv_hmd_display_state', [self::class,'stateAjax']);
        add_action('wp_ajax_hmd_directory_live', [self::class,'directoryAjax']);
        add_action('wp_ajax_nopriv_hmd_directory_live', [self::class,'directoryAjax']);
    }
    public static function rewrite(): void { add_rewrite_rule('^hmd-display/([^/]+)/?$', 'index.php?hmd_display_uid=$matches[1]', 'top'); }
    public static function vars(array $vars): array { $vars[]='hmd_display_uid'; return $vars; }
    public static function url(string $uid): string { return home_url('/hmd-display/'.rawurlencode($uid).'/'); }

    public static function stateAjax(): void {
        nocache_headers();
        $uid=sanitize_text_field(wp_unslash($_GET['uid']??''));
        if($uid==='') wp_send_json(['ok'=>false],400);
        $display=(new \HMD\Modules\Displays\DisplayRepository())->getByUid($uid);
        if(!$display||($display['status']??'active')!=='active') wp_send_json(['ok'=>false],404);
        if(($display['display_type']??'room')==='totem'){ $rr=class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')?\HMD\Modules\Displays\TemplateScheduleService::resolve($display):['template_id'=>(string)($display['template_id']??'')]; wp_send_json(['ok'=>true,'meeting_id'=>0,'template_id'=>(string)$rr['template_id'],'totem'=>true]); }
        $meeting=\HMD\Modules\Meetings\MeetingRepository::activeForDisplay((int)$display['id']);
        $state=[
            'ok'=>true,
            'meeting_id'=>$meeting?(int)$meeting['id']:0,
            'template_id'=>$meeting?(string)$meeting['template_id']:'',
            'checked_at'=>\HMD\Modules\Meetings\MeetingRepository::hotelNow(),
        ];
        /** Hook para futuras optimizaciones (cache, profiler, DisplayStateService). */
        $state=apply_filters('hmd/display_state_response',$state,$display,$meeting);
        wp_send_json($state);
    }


    public static function directoryAjax(): void {
        nocache_headers();
        $limit=max(1,min(50,absint($_GET['limit']??12)));$uid=sanitize_text_field(wp_unslash($_GET['uid']??''));$rows=[];$profile=null;$display=null;
        if($uid!=='')$display=(new \HMD\Modules\Displays\DisplayRepository())->getByUid($uid);
        if($display&&($display['display_type']??'room')==='totem'&&class_exists('\\HMD\\Modules\\Displays\\TotemProfileService'))$profile=\HMD\Modules\Displays\TotemProfileService::get((int)$display['id']);
        $source=($display&&$profile)?\HMD\Modules\Meetings\MeetingRepository::directoryForTotem((int)$display['id'],array_merge($profile,['limit'=>$limit])):\HMD\Modules\Meetings\MeetingRepository::directoryToday($limit);
        $now=\HMD\Modules\Meetings\MeetingRepository::hotelNow();$nextAssigned=false;
        foreach($source as $m){
            $isActive=$now>=(string)$m['starts_at']&&$now<(string)$m['ends_at'];$isFuture=$now<(string)$m['starts_at'];
            $status=$isActive?'active':($isFuture&&!$nextAssigned?'next':($isFuture?'later':'ended'));if($status==='next')$nextAssigned=true;
            if(!isset($m['room_level'])){
                $levels=[];$locs=[];foreach(\HMD\Modules\Meetings\MeetingRepository::roomIds((int)$m['id']) as $rid){$rr=(new \HMD\Modules\Rooms\RoomRepository())->getById((int)$rid);if(!$rr)continue;$lv=trim((string)($rr['level']??''));if($lv!=='')$levels[]=$lv;if(!empty($rr['location']))$locs[]=$rr['location'];}
                $m['room_level']=implode(' · ',array_values(array_unique($levels)));$m['room_location']=implode(' · ',array_values(array_unique($locs)));
            }
            $rows[]=['id'=>(int)$m['id'],'name'=>(string)$m['name'],'company'=>(string)$m['company'],'room'=>(string)($m['room_name']??''),'location'=>(string)($m['room_location']??''),'level'=>(string)($m['room_level']??$m['room_location']??''),'schedule'=>substr((string)$m['starts_at'],11,5).' — '.substr((string)$m['ends_at'],11,5),'start'=>(string)$m['starts_at'],'end'=>(string)$m['ends_at'],'status'=>$status,'logo'=>!empty($m['company_logo_id'])?(wp_get_attachment_image_url((int)$m['company_logo_id'],'medium')?:''):''];
        }
        wp_send_json(['ok'=>true,'rows'=>$rows,'checked_at'=>$now]);
    }

    public static function route(): void {
        $uid=(string)get_query_var('hmd_display_uid'); if($uid==='') return;
        $display=(new \HMD\Modules\Displays\DisplayRepository())->getByUid($uid);
        if(!$display){ status_header(404); self::statePage('Display no encontrado','El UID solicitado no corresponde a ningún Display.'); exit; }
        if(($display['status']??'active')!=='active'){ status_header(503); self::statePage('Display inactivo','Este Display está desactivado.'); exit; }
        if(($display['display_type']??'room')==='totem'){
            $resolved=class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')?\HMD\Modules\Displays\TemplateScheduleService::resolve($display):['template_id'=>(string)($display['template_id']??'')];$templateId=(string)$resolved['template_id'];$template=$templateId!==''?\HMD\Modules\Templates\TemplateService::find($templateId):null;
            if(!$template){self::statePage('Totem sin Template','Asigna un Template base al Totem.');exit;}
            {$displayRoom=(new \HMD\Modules\Rooms\RoomRepository())->getById((int)($display['room_id']??0));self::renderDisplay($display,['id'=>0,'name'=>'','company'=>'','company_logo_id'=>0,'starts_at'=>'','ends_at'=>''],[],$template,$displayRoom?:[]);exit;}
        }
        $meeting=\HMD\Modules\Meetings\MeetingRepository::activeForDisplay((int)$display['id']);
        if(!$meeting){
            $resolved=class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')?\HMD\Modules\Displays\TemplateScheduleService::resolve($display):['template_id'=>(string)($display['template_id']??'')];$idleId=(string)$resolved['template_id'];
            $idle=$idleId!==''?\HMD\Modules\Templates\TemplateService::find($idleId):null;
            if($idle){$displayRoom=(new \HMD\Modules\Rooms\RoomRepository())->getById((int)($display['room_id']??0));self::renderDisplay($display,['id'=>0,'name'=>'','company'=>'','company_logo_id'=>0,'starts_at'=>'','ends_at'=>''],[],$idle,$displayRoom?:[]);exit;}
            $next=\HMD\Modules\Meetings\MeetingRepository::nextForDisplay((int)$display['id']);
            $msg=$next ? 'Próxima programación: '.esc_html(substr($next['starts_at'],0,10).' '.substr($next['starts_at'],11,5)) : 'No hay ninguna reunión programada actualmente.';
            self::statePage('HMDisplay',$msg,(string)$display['uid'],0); exit;
        }
        $template=\HMD\Modules\Templates\TemplateService::find((string)$meeting['template_id']);
        if(!$template){ status_header(500); self::statePage('Contenido no disponible','La reunión activa no tiene un Template válido.'); exit; }
        $room=(new \HMD\Modules\Rooms\RoomRepository())->getById((int)$meeting['room_id']);$roomNames=\HMD\Modules\Meetings\MeetingRepository::roomNames((int)$meeting['id']);if($roomNames)$room=['name'=>implode(' · ',$roomNames)];
        $displayRoom=(new \HMD\Modules\Rooms\RoomRepository())->getById((int)($display['room_id']??0));self::renderDisplay($display,$meeting,$room?:[],$template,$displayRoom?:[]); exit;
    }

    private static function renderDisplay(array $display,array $meeting,array $room,array $template,array $displayRoom=[]): void {
        $layout=is_array($template['layout']??null)?$template['layout']:['width'=>1920,'height'=>1080,'components'=>[]];
        $galleryData=[];$directoryData=[];$totemProfile=(($display['display_type']??'room')==='totem'&&class_exists('\\HMD\\Modules\\Displays\\TotemProfileService'))?\HMD\Modules\Displays\TotemProfileService::get((int)$display['id']):null;
        $directoryLimit=0;foreach(($layout['components']??[]) as $dc){if(($dc['type']??'')==='meeting_directory'){$directoryLimit=max($directoryLimit,(int)($dc['properties']['directoryLimit']??8));}}
        if($directoryLimit){$dirSource=$totemProfile?\HMD\Modules\Meetings\MeetingRepository::directoryForTotem((int)$display['id'],array_merge($totemProfile,['limit'=>$directoryLimit])):\HMD\Modules\Meetings\MeetingRepository::directoryToday($directoryLimit);$dirNow=\HMD\Modules\Meetings\MeetingRepository::hotelNow();$nextAssigned=false;foreach($dirSource as $dm){$isActive=$dirNow>=(string)$dm['starts_at']&&$dirNow<(string)$dm['ends_at'];$isFuture=$dirNow<(string)$dm['starts_at'];$dirStatus=$isActive?'active':($isFuture&&!$nextAssigned?'next':($isFuture?'later':'ended'));if($dirStatus==='next')$nextAssigned=true;$directoryData[]=['id'=>(int)$dm['id'],'name'=>(string)$dm['name'],'company'=>(string)$dm['company'],'room'=>(string)($dm['room_name']??''),'location'=>(string)($dm['room_location']??''),'level'=>(string)($dm['room_level']??$dm['room_location']??''),'schedule'=>substr((string)$dm['starts_at'],11,5).' — '.substr((string)$dm['ends_at'],11,5),'start'=>(string)$dm['starts_at'],'end'=>(string)$dm['ends_at'],'status'=>$dirStatus,'logo'=>!empty($dm['company_logo_id'])?(wp_get_attachment_image_url((int)$dm['company_logo_id'],'medium')?:''):''];}}
        foreach(($layout['components']??[]) as $c){
            if(($c['type']??'')!=='dynamic_gallery') continue;
            $gid=(string)($c['properties']['galleryId']??'');
            if($gid!==''&&!isset($galleryData[$gid])) $galleryData[$gid]=\HMD\Modules\Galleries\GalleryService::playback($gid);
        }
        $logo=!empty($meeting['company_logo_id'])?wp_get_attachment_image_url((int)$meeting['company_logo_id'],'full'):'';
        $start=(string)($meeting['starts_at']??'');$end=(string)($meeting['ends_at']??'');$data=['name'=>(string)($meeting['name']??''),'company'=>(string)($meeting['company']??''),'room'=>(string)($room['name']??''),'start'=>$start?substr($start,11,5):'','end'=>$end?substr($end,11,5):'','schedule'=>($start&&$end)?substr($start,11,5).' — '.substr($end,11,5):'','company_logo'=>$logo?:'','display_room'=>(string)($displayRoom['name']??'')];
        $css=plugins_url('src/Modules/Templates/Assets/admin.css',HMD_PLUGIN_FILE);
        $js=plugins_url('src/Modules/Templates/Assets/preview.js',HMD_PLUGIN_FILE);
        $background=sanitize_hex_color((string)($layout['background']??'')) ?: 'var(--hmd-blue-shade)';
        $w=max(1,(int)($layout['width']??($template['width']??1920)));
        $h=max(1,(int)($layout['height']??($template['height']??1080)));
        echo '<!doctype html><html><head><meta charset="'.esc_attr(get_bloginfo('charset')).'"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"><title>'.esc_html($display['name'].(!empty($meeting['name'])?' · '.$meeting['name']:'')).'</title><link rel="stylesheet" href="'.esc_url($css.'?ver='.HMD_VERSION).'"><style>html,body{margin:0;width:100%;height:100%;overflow:hidden;background:'.esc_attr($background).'}.hmd-public-viewport{position:fixed;inset:0;overflow:hidden;background:'.esc_attr($background).'}.hmd-public-stage{position:absolute;left:50%;top:50%;width:'.(int)$w.'px;height:'.(int)$h.'px;transform-origin:center center;overflow:hidden;background:'.esc_attr($background).'}.hmd-public-stage .hmd-render-component{position:absolute;box-sizing:border-box}.hmd-public-stage img{max-width:none;max-height:none}</style><style>.hmd-native-directory-scene{position:absolute;left:0;right:0;top:var(--hmd-directory-template-top,250px);bottom:70px;z-index:9000;box-sizing:border-box;padding:0 70px;overflow:hidden}.hmd-native-directory-inner{width:100%;height:100%;box-sizing:border-box}.hmd-native-directory-scene [data-meeting-directory]{display:grid!important;grid-template-columns:1fr!important;grid-template-rows:auto minmax(0,1fr) auto!important;width:100%!important;height:100%!important;max-width:none!important;box-sizing:border-box!important;overflow:hidden!important}.hmd-native-directory-scene .hmd-directory-header{grid-row:1;width:100%}.hmd-native-directory-scene .hmd-totem-directory-title{width:100%!important;margin:0 0 20px!important;padding:0 0 14px!important;font-size:42px!important;line-height:1.05!important;white-space:nowrap!important;text-align:left!important}.hmd-native-directory-scene .hmd-directory-list{grid-row:2;width:100%!important;min-width:0!important;overflow:hidden!important}.hmd-native-directory-scene .hmd-directory-row{width:100%!important;max-width:none!important;min-width:0!important}.hmd-native-directory-scene .hmd-directory-footer{grid-row:3;display:flex!important;justify-content:flex-end!important;width:100%!important;margin-top:12px!important;padding-top:10px!important}.hmd-native-directory-scene .hmd-directory-pager{position:static!important;inset:auto!important;width:auto!important;margin:0!important;padding:0!important;border:0!important;font-size:22px!important;white-space:nowrap!important}.hmd-native-directory-scene .hmd-directory-room{white-space:normal!important;overflow:visible!important}.hmd-native-directory-scene .hmd-directory-schedule{white-space:nowrap!important;overflow:visible!important}</style></head><body><div class="hmd-public-viewport"><div id="hmd-public-stage" class="hmd-public-stage hmd-render-stage" data-native-width="'.(int)$w.'" data-native-height="'.(int)$h.'">';
        echo \HMD\Modules\Templates\Designer\Renderer::render($layout);
        echo '</div></div><script>(function(){const uid='.wp_json_encode((string)$display['uid']).',current='.(int)$meeting['id'].',url='.wp_json_encode(admin_url('admin-ajax.php')).';let busy=false;async function check(){if(busy)return;busy=true;try{const r=await fetch(url+"?action=hmd_display_state&uid="+encodeURIComponent(uid)+"&_="+Date.now(),{cache:"no-store",credentials:"same-origin"});const d=await r.json();if(d&&d.ok&&Number(d.meeting_id)!==Number(current)){location.reload();return}}catch(e){}finally{busy=false}}setInterval(check,10000);})();</script><script>window.HMDTotemMode='.wp_json_encode((($display['display_type']??'room')==='totem')).';window.HMDTotemProfile='.wp_json_encode($totemProfile?:[]).';window.HMDDisplayUid='.wp_json_encode((string)$display['uid']).';window.HMDDirectoryAjaxUrl='.wp_json_encode(admin_url('admin-ajax.php')).';window.HMDWeatherAjaxUrl='.wp_json_encode(admin_url('admin-ajax.php')).';window.HMDDirectoryData='.wp_json_encode($directoryData).';window.HMDGalleryData='.wp_json_encode($galleryData).';window.HMDMeetingData='.wp_json_encode($data).';(function(){const s=document.getElementById("hmd-public-stage");if(!s)return;function fit(){const w=Number(s.dataset.nativeWidth)||1920,h=Number(s.dataset.nativeHeight)||1080,scale=Math.min(window.innerWidth/w,window.innerHeight/h);s.style.transform="translate(-50%,-50%) scale("+scale+")"}fit();window.addEventListener("resize",fit);window.addEventListener("orientationchange",fit)})();</script><script>(function(){if(window.HMDTotemMode){const p=window.HMDTotemProfile||{},el=document.querySelector("[data-meeting-directory]");if(el){el.dataset.directoryPerPage=String(p.per_page||el.dataset.directoryPerPage||6);el.dataset.directoryPageDuration=String(p.page_seconds||el.dataset.directoryPageDuration||8);el.dataset.hmdWayfinding=p.wayfinding?"1":"0";el.dataset.hmdGroupLevel=(p.group_level||p.sort==="location_time"||p.sort==="location_room"||p.sort==="status_time")?"1":"0";el.dataset.hmdEmpty=p.empty_state||"information";el.dataset.hmdDirectoryTitle=p.directory_title||"TODAY’S MEETINGS";el.dataset.hmdWayfindingStyle=p.wayfinding_style||"arrow";el.dataset.hmdTransition=p.transition||"fade";el.dataset.hmdOperationalSort=p.sort||"time";}}})();</script><script src="'.esc_url($js.'?ver='.HMD_VERSION).'"></script><script>(function(){
if(!window.HMDTotemMode)return;
const profile=window.HMDTotemProfile||{},mode=profile.mode||"directory";
const stage=document.getElementById("hmd-public-stage");
const dir=stage&&stage.querySelector("[data-meeting-directory]");
const gal=stage&&stage.querySelector("[data-type=dynamic_gallery]");
if(!stage)return;if(mode==="information"){if(dir)dir.style.display="none";return}if(mode==="directory"){
if(gal)gal.style.display="none";if(!dir)return;
const host=dir.closest(".hmd-render-component")||dir;
const native=document.createElement("section");native.id="hmd-native-directory-scene";native.className="hmd-native-directory-scene";
const stageRect=stage.getBoundingClientRect(),hostRect=host.getBoundingClientRect(),scale=stageRect.width/(Number(stage.dataset.nativeWidth)||1920);
const templateTop=scale>0?Math.max(0,(hostRect.top-stageRect.top)/scale):250;
native.style.setProperty("--hmd-directory-template-top",templateTop+"px");
const inner=document.createElement("div");inner.className="hmd-native-directory-inner";native.appendChild(inner);stage.appendChild(native);inner.appendChild(dir);
if(host!==dir)host.style.display="none";dir.style.display="";dir.style.position="relative";dir.style.inset="auto";dir.style.width="100%";dir.style.height="100%";dir.style.maxWidth="none";dir.style.maxHeight="none";return;
}if(!dir||!gal)return;

const pack=(window.HMDGalleryData||{})[gal.dataset.galleryId]||{};
const imgs=Array.isArray(pack)?pack:(pack.images||[]);
if(!imgs.length)return;

const directoryDuration=Math.max(5,Number(dir.dataset.directoryDuration||45));
const defaultDuration=Math.max(2,Number(pack.default_duration||10));
const transition=Math.max(0,Number(pack.transition_duration||1000));

/* The full Template is the directory scene. Gallery component itself is hidden:
   hotel images are rendered in a separate overlay covering the native 1080x1920 stage. */
gal.style.display="none";

const overlay=document.createElement("div");
overlay.id="hmd-totem-image-scene";
overlay.style.cssText="position:absolute;inset:0;width:100%;height:100%;z-index:10000;display:none;overflow:hidden;background:#000";
const image=document.createElement("img");
image.alt="";
image.style.cssText="display:block;width:100%;height:100%;max-width:none;max-height:none;object-fit:cover;opacity:1";
overlay.appendChild(image);
stage.appendChild(overlay);

const slides=imgs.map(x=>({
    type:"image",
    data:x,
    duration:Math.max(2,Number(x.duration||defaultDuration))
})).concat([{type:"directory",duration:directoryDuration}]);

let index=0,timer=null;
function show(){
    const slide=slides[index%slides.length];
    if(slide.type==="directory"){
        overlay.style.display="none";
    }else{
        const x=slide.data||{};
        overlay.style.display="block";
        image.style.transition="opacity "+transition+"ms ease";
        image.style.opacity="0";
        const pre=new Image();
        pre.onload=()=>{
            image.src=x.url||"";
            image.alt=x.alt||"";
            image.style.objectFit=x.fit||gal.dataset.fit||"cover";
            image.style.objectPosition=`${Number(x.focus_x??50)}% ${Number(x.focus_y??50)}%`;
            requestAnimationFrame(()=>image.style.opacity="1");
        };
        pre.src=x.url||"";
    }
    index++;
    clearTimeout(timer);
    timer=setTimeout(show,slide.duration*1000);
}
show();
})();</script></script></body></html>';
    }

    private static function statePage(string $title,string $message,string $uid='',int $meetingId=0): void {
        $watch='';if($uid!==''){$watch='<script>(function(){const uid='.wp_json_encode($uid).',current='.(int)$meetingId.',url='.wp_json_encode(admin_url('admin-ajax.php')).';let busy=false;async function check(){if(busy)return;busy=true;try{const r=await fetch(url+"?action=hmd_display_state&uid="+encodeURIComponent(uid)+"&_="+Date.now(),{cache:"no-store",credentials:"same-origin"});const d=await r.json();if(d&&d.ok&&Number(d.meeting_id)!==Number(current)){location.reload();return}}catch(e){}finally{busy=false}}setInterval(check,10000);})();</script>';}
        echo '<!doctype html><html><head><meta charset="'.esc_attr(get_bloginfo('charset')).'"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.esc_html($title).'</title><style>html,body{margin:0;height:100%;background:#001137;color:#fff;font-family:Arial,sans-serif}.hmd-state{height:100%;display:grid;place-items:center;text-align:center;padding:5vw;box-sizing:border-box}.hmd-state h1{font-size:4vw;margin:0 0 1rem}.hmd-state p{font-size:2vw;opacity:.85}</style></head><body><main class="hmd-state"><div><h1>'.esc_html($title).'</h1><p>'.$message.'</p></div></main>'.$watch.'</body></html>';
    }
}
