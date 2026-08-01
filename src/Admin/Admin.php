<?php
namespace HMD\Admin;

defined('ABSPATH') || exit;

final class Admin {
    public static function register(): void {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function menu(): void {
        add_menu_page(
            'HM Display',
            'HM Display',
            'manage_options',
            'hmd-dashboard',
            [self::class, 'render']
        );
    }

    public static function assets(string $hook): void {
        $page=sanitize_key($_GET['page']??'');
        if(strpos($page,'hmd-')!==0)return;
        wp_enqueue_style('hmd-admin-ui',plugins_url('src/Admin/admin-ui.css',HMD_PLUGIN_FILE),[],HMD_VERSION);
    }
    public static function render(): void {
        if(!current_user_can('manage_options'))return;
        $meetings=class_exists('\\HMD\\Modules\\Meetings\\MeetingRepository')?\HMD\Modules\Meetings\MeetingRepository::all():[];
        $displays=class_exists('\\HMD\\Modules\\Displays\\DisplayRepository')?(new \HMD\Modules\Displays\DisplayRepository())->getAll():[];
        $templates=class_exists('\\HMD\\Modules\\Templates\\TemplateService')?\HMD\Modules\Templates\TemplateService::all():[];
        $rooms=class_exists('\\HMD\\Modules\\Rooms\\RoomRepository')?(new \HMD\Modules\Rooms\RoomRepository())->getAll():[];
        $now=\HMD\Modules\Meetings\MeetingRepository::hotelNow();$today=substr($now,0,10);$active=[];$upcoming=[];$todayRows=[];$warnings=[];$totems=0;$inactiveDisplays=0;$liveDisplays=0;$idleDisplays=0;$usedRoomIds=[];
        foreach($meetings as $m){if(($m['status']??'')!=='active')continue;$s=(string)($m['starts_at']??'');$e=(string)($m['ends_at']??'');if(substr($s,0,10)===$today)$todayRows[]=$m;if($s<=$now&&$e>$now)$active[]=$m;elseif($s>$now)$upcoming[]=$m;}
        usort($upcoming,fn($x,$y)=>strcmp($x['starts_at']??'',$y['starts_at']??''));
        foreach($displays as $d){$isTotem=(($d['display_type']??'room')==='totem');$isActive=(($d['status']??'active')==='active');if($isTotem)$totems++;if(!$isActive)$inactiveDisplays++;elseif(!$isTotem){$dm=\HMD\Modules\Meetings\MeetingRepository::activeForDisplay((int)$d['id']);if($dm)$liveDisplays++;else $idleDisplays++;}if(empty($d['template_id']))$warnings[]=['type'=>'Display sin Template','text'=>$d['name']??'Display','url'=>admin_url('admin.php?page=hmd-displays&action=edit&id='.(int)$d['id'])];}
        foreach($active as $m){$roomNames=\HMD\Modules\Meetings\MeetingRepository::roomNames((int)$m['id']);foreach(\HMD\Modules\Meetings\MeetingRepository::roomIds((int)$m['id']) as $rid)$usedRoomIds[$rid]=true;$ds=\HMD\Modules\Meetings\MeetingRepository::displayNames((int)$m['id']);if(!$roomNames)$warnings[]=['type'=>'Reunión sin sala','text'=>$m['name'],'url'=>admin_url('admin.php?page=hmd-meetings&action=edit&id='.(int)$m['id'])];if(!$ds)$warnings[]=['type'=>'Reunión sin Display','text'=>$m['name'],'url'=>admin_url('admin.php?page=hmd-meetings&action=edit&id='.(int)$m['id'])];}
        // Daily Operations + Smart Alerts.
        usort($todayRows,fn($x,$y)=>strcmp((string)($x['starts_at']??''),(string)($y['starts_at']??'')));
        $displayById=[];foreach($displays as $d)$displayById[(int)$d['id']]=$d;
        $smartWarnings=[];$agenda=[];
        foreach($todayRows as $m){
            $mid=(int)$m['id'];$roomIds=\HMD\Modules\Meetings\MeetingRepository::roomIds($mid);$roomNames=\HMD\Modules\Meetings\MeetingRepository::roomNames($mid);$displayIds=\HMD\Modules\Meetings\MeetingRepository::displayIds($mid);$displayNames=\HMD\Modules\Meetings\MeetingRepository::displayNames($mid);
            $starts=(string)($m['starts_at']??'');$ends=(string)($m['ends_at']??'');$status=$starts<=$now&&$ends>$now?'live':($starts>$now?'next':'done');
            $agenda[]=['meeting'=>$m,'rooms'=>$roomNames,'displays'=>$displayNames,'status'=>$status];
            if($status!=='done'){
                $edit=admin_url('admin.php?page=hmd-meetings&action=edit&id='.$mid);
                if(!$roomIds)$smartWarnings[]=['severity'=>'high','type'=>'Reunión sin Room','text'=>$m['name'],'detail'=>'No tiene ninguna sala asignada.','url'=>$edit];
                if(!$displayIds)$smartWarnings[]=['severity'=>'high','type'=>'Reunión sin Display','text'=>$m['name'],'detail'=>'No aparecerá en ninguna pantalla.','url'=>$edit];
                foreach($displayIds as $did){$dd=$displayById[(int)$did]??null;if($dd&&(($dd['status']??'active')!=='active'))$smartWarnings[]=['severity'=>'high','type'=>'Display inactivo','text'=>$m['name'],'detail'=>($dd['name']??'Display').' está asignado pero inactivo.','url'=>$edit];}
                if($starts>$now && strtotime($starts)-strtotime($now)<=3600)$smartWarnings[]=['severity'=>'info','type'=>'Comienza pronto','text'=>$m['name'],'detail'=>'Empieza a las '.substr($starts,11,5).'.','url'=>$edit];
            }
        }
        // Detect overlaps in today's agenda when meetings share a Room or Display.
        $n=count($todayRows);for($i=0;$i<$n;$i++){for($j=$i+1;$j<$n;$j++){
            $a=$todayRows[$i];$b=$todayRows[$j];if(($a['ends_at']??'')<=($b['starts_at']??'')||($b['ends_at']??'')<=($a['starts_at']??''))continue;
            $ar=\HMD\Modules\Meetings\MeetingRepository::roomIds((int)$a['id']);$br=\HMD\Modules\Meetings\MeetingRepository::roomIds((int)$b['id']);$ad=\HMD\Modules\Meetings\MeetingRepository::displayIds((int)$a['id']);$bd=\HMD\Modules\Meetings\MeetingRepository::displayIds((int)$b['id']);
            if(array_intersect($ar,$br)||array_intersect($ad,$bd))$smartWarnings[]=['severity'=>'high','type'=>'Posible solapamiento','text'=>$a['name'].' / '.$b['name'],'detail'=>'Comparten Room o Display durante horarios coincidentes.','url'=>admin_url('admin.php?page=hmd-meetings')];
        }}
        $warnings=array_merge($smartWarnings,$warnings);
        $next=array_slice($upcoming,0,6);
        echo '<div class="wrap hmd-admin-ui hmd-ops-dashboard"><div class="hmd-ui-header"><div><span class="hmd-ui-eyebrow">HMDisplay · Operación</span><h1>Panel de control</h1><p>'.esc_html(wp_date('l, j F Y',strtotime($today))).' · Estado actual del sistema de señalización.</p></div><div class="hmd-ui-actions"><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=operations')).'">Abrir Control Center</a><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-meetings&action=new')).'">+ Nueva reunión</a><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays&action=new')).'">+ Nuevo Display</a></div></div>';
        echo '<div class="hmd-kpis hmd-dashboard-kpis"><div><strong>'.count($active).'</strong><span>Reuniones ahora</span></div><div><strong>'.count($todayRows).'</strong><span>Reuniones de hoy</span></div><div><strong>'.$liveDisplays.'</strong><span>Displays en reunión</span></div><div><strong>'.$idleDisplays.'</strong><span>Displays en reposo</span></div><div><strong>'.count($usedRoomIds).'</strong><span>Rooms en uso</span></div><div class="'.($warnings?'has-warning':'').'"><strong>'.count($warnings).'</strong><span>Avisos</span></div></div>';
        echo '<div class="hmd-ops-grid"><section class="hmd-ops-card hmd-ops-now"><div class="hmd-ops-head"><div><span class="hmd-ui-eyebrow">EN DIRECTO</span><h2>Ahora en el hotel</h2></div><span class="hmd-live-dot">Actual</span></div>';
        if(!$active)echo '<div class="hmd-ops-empty">No hay reuniones activas en este momento.</div>';else foreach($active as $m){$rooms=\HMD\Modules\Meetings\MeetingRepository::roomNames((int)$m['id']);$ds=\HMD\Modules\Meetings\MeetingRepository::displayNames((int)$m['id']);echo '<div class="hmd-live-meeting"><div><strong>'.esc_html($m['name']).'</strong><span>'.esc_html($m['company']?:'—').'</span></div><div><small>SALAS</small><span>'.esc_html($rooms?implode(' · ',$rooms):'Sin sala').'</span></div><div><small>DISPLAYS</small><span>'.esc_html($ds?implode(' · ',$ds):'Sin Display').'</span></div><div><small>HASTA</small><span>'.esc_html(substr($m['ends_at'],11,5)).'</span></div><a href="'.esc_url(admin_url('admin.php?page=hmd-meetings&action=edit&id='.(int)$m['id'])).'">Editar</a></div>';}
        echo '</section><section class="hmd-ops-card"><div class="hmd-ops-head"><div><span class="hmd-ui-eyebrow">AGENDA</span><h2>Próximas reuniones</h2></div><a href="'.esc_url(admin_url('admin.php?page=hmd-meetings')).'">Ver todas</a></div>';
        if(!$next)echo '<div class="hmd-ops-empty">No hay próximas reuniones programadas.</div>';else foreach($next as $m){$rooms=\HMD\Modules\Meetings\MeetingRepository::roomNames((int)$m['id']);echo '<a class="hmd-next-meeting" href="'.esc_url(admin_url('admin.php?page=hmd-meetings&action=edit&id='.(int)$m['id'])).'"><time><strong>'.esc_html(substr($m['starts_at'],11,5)).'</strong><span>'.esc_html(substr($m['starts_at'],0,10)===$today?'Hoy':wp_date('d M',strtotime($m['starts_at']))).'</span></time><div><strong>'.esc_html($m['name']).'</strong><span>'.esc_html($rooms?implode(' · ',$rooms):'Sin sala').' · '.esc_html($m['company']?:'—').'</span></div></a>';}
        echo '</section></div>';
        echo '<section class="hmd-ops-card hmd-daily-operations"><div class="hmd-ops-head"><div><span class="hmd-ui-eyebrow">DAILY OPERATIONS</span><h2>Agenda operativa de hoy</h2></div><span class="hmd-daily-clock">'.esc_html(substr($now,11,5)).'</span></div>';
        if(!$agenda)echo '<div class="hmd-ops-empty">No hay reuniones programadas para hoy.</div>';else{
            echo '<div class="hmd-daily-timeline">';
            foreach($agenda as $item){$m=$item['meeting'];$st=$item['status'];$label=$st==='live'?'EN CURSO':($st==='next'?'PRÓXIMA':'FINALIZADA');
                echo '<a class="hmd-daily-row is-'.esc_attr($st).'" href="'.esc_url(admin_url('admin.php?page=hmd-meetings&action=edit&id='.(int)$m['id'])).'"><time><strong>'.esc_html(substr($m['starts_at'],11,5)).'</strong><span>'.esc_html(substr($m['ends_at'],11,5)).'</span></time><i></i><div class="hmd-daily-main"><span class="hmd-daily-status">'.esc_html($label).'</span><strong>'.esc_html($m['name']).'</strong><small>'.esc_html($m['company']?:'—').'</small></div><div class="hmd-daily-resource"><small>ROOM</small><strong>'.esc_html($item['rooms']?implode(' · ',$item['rooms']):'Sin Room').'</strong></div><div class="hmd-daily-resource"><small>DISPLAYS</small><strong>'.esc_html($item['displays']?implode(' · ',$item['displays']):'Sin Display').'</strong></div></a>';
            }
            echo '</div>';
        }
        echo '</section>';
        echo '<div class="hmd-ops-grid hmd-ops-lower"><section class="hmd-ops-card"><div class="hmd-ops-head"><div><span class="hmd-ui-eyebrow">PANTALLAS</span><h2>Estado de Displays</h2></div><a href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=operations')).'">Control Center</a></div><div class="hmd-display-health"><div><strong>'.$liveDisplays.'</strong><span>En reunión</span></div><div><strong>'.$idleDisplays.'</strong><span>En reposo</span></div><div><strong>'.$inactiveDisplays.'</strong><span>Inactivos</span></div><div><strong>'.$totems.'</strong><span>Tótems</span></div></div><div class="hmd-display-links">';
        foreach(array_slice($displays,0,8) as $d){$url=class_exists('\\HMD\\Modules\\Renderer\\PublicRenderer')?\HMD\Modules\Renderer\PublicRenderer::url((string)$d['uid']):'';echo '<div><span><strong>'.esc_html($d['name']).'</strong><small>'.esc_html(($d['display_type']??'room')==='totem'?'Tótem':'Sala').' · '.esc_html($d['resolution']??'').'</small></span>'.($url?'<a target="_blank" rel="noopener" href="'.esc_url($url).'">Abrir ↗</a>':'').'</div>';}
        echo '</div></section><section class="hmd-ops-card"><div class="hmd-ops-head"><div><span class="hmd-ui-eyebrow">CONTROL</span><h2>Avisos</h2></div><span class="hmd-warning-count">'.count($warnings).'</span></div>';
        if(!$warnings)echo '<div class="hmd-ok-state"><strong>Todo configurado</strong><span>No se detectan incidencias de configuración.</span></div>';else foreach(array_slice($warnings,0,12) as $w)echo '<a class="hmd-warning-row is-'.esc_attr($w['severity']??'normal').'" href="'.esc_url($w['url']).'"><span>!</span><div><strong>'.esc_html($w['type']).'</strong><small>'.esc_html($w['text']).(($w['detail']??'')?' · '.esc_html($w['detail']):'').'</small></div><b>Revisar →</b></a>';
        echo '</section></div>';
        $displayGroups=class_exists('\\HMD\\Modules\\Displays\\DisplayGroupService')?\HMD\Modules\Displays\DisplayGroupService::all():[];
        if($displayGroups){echo '<section class="hmd-ops-card hmd-dashboard-groups"><div class="hmd-ops-head"><div><span class="hmd-ui-eyebrow">ZONAS</span><h2>Display Groups</h2></div><a href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=groups')).'">Gestionar</a></div><div class="hmd-dashboard-group-grid">';foreach($displayGroups as $g){$ids=array_map('intval',$g['display_ids']??[]);$live=0;foreach($ids as $did)if(\HMD\Modules\Meetings\MeetingRepository::activeForDisplay($did))$live++;echo '<a href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=operations')).'"><strong>'.esc_html($g['name']).'</strong><span>'.count($ids).' Displays · '.$live.' en reunión</span></a>';}echo '</div></section>';}
        echo '<div class="hmd-module-grid"><a href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=operations')).'"><strong>Control Center</strong><span>Supervisión visual de todas las pantallas.</span></a><a href="'.esc_url(admin_url('admin.php?page=hmd-meetings')).'"><strong>Reuniones</strong><span>Programación y asignaciones.</span></a><a href="'.esc_url(admin_url('admin.php?page=hmd-rooms')).'"><strong>Rooms</strong><span>'.count($rooms).' salas configuradas.</span></a><a href="'.esc_url(admin_url('admin.php?page=hmd-displays')).'"><strong>Displays</strong><span>'.count($displays).' pantallas físicas y URLs.</span></a><a href="'.esc_url(admin_url('admin.php?page=hmd-templates')).'"><strong>Templates</strong><span>'.count($templates).' diseños disponibles.</span></a><a href="'.esc_url(admin_url('admin.php?page=hmd-galleries')).'"><strong>Contenido</strong><span>Galerías y carruseles.</span></a></div></div>';
    }
}
