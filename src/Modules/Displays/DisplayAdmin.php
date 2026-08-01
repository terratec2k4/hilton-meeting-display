<?php
namespace HMD\Modules\Displays;

use HMD\Modules\Rooms\RoomRepository;

defined('ABSPATH') || exit;

final class DisplayAdmin
{
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_post_hmd_save_display', [self::class, 'save']);
        add_action('admin_post_hmd_delete_display', [self::class, 'delete']);
        add_action('admin_post_hmd_update_display', [self::class, 'update']);
        add_action('admin_post_hmd_save_display_group', [self::class, 'saveGroup']);
        add_action('admin_post_hmd_delete_display_group', [self::class, 'deleteGroup']);
        add_action('admin_post_hmd_save_totem_preset', [self::class, 'saveTotemPreset']);
        add_action('admin_post_hmd_delete_totem_preset', [self::class, 'deleteTotemPreset']);
    }

    public static function menu(): void
    {
        add_submenu_page(
            'hmd-dashboard',
            'Displays',
            'Displays',
            'manage_options',
            'hmd-displays',
            [self::class, 'render']
        );
        add_submenu_page(
            'hmd-dashboard',
            'Smart Totems',
            'Smart Totems',
            'manage_options',
            'hmd-smart-totems',
            [self::class, 'renderSmartTotems']
        );
    }

    public static function renderSmartTotems(): void
    {
        if (!current_user_can('manage_options')) return;
        $repo=new DisplayRepository();$displays=$repo->getAll();
        $rooms=[];if(class_exists('\\HMD\\Modules\\Rooms\\RoomRepository')){$loaded=(new \HMD\Modules\Rooms\RoomRepository())->getAll();$rooms=is_array($loaded)?$loaded:[];}
        $view=sanitize_key($_GET['view']??'operations');
        echo '<div class="wrap hmd-admin-ui"><div class="hmd-page-title"><div><span class="hmd-ui-eyebrow">HMDisplay</span><h1>Smart Totems</h1><p>Centro independiente para gestionar directorios, contenido y operación de los tótems.</p></div><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays')).'">Inventario físico →</a></div>';
        echo '<div class="hmd-display-viewbar"><a class="'.($view==='operations'?'is-active':'').'" href="'.esc_url(admin_url('admin.php?page=hmd-smart-totems&view=operations')).'">Operación</a><a class="'.($view==='presets'?'is-active':'').'" href="'.esc_url(admin_url('admin.php?page=hmd-smart-totems&view=presets')).'">Presets</a></div>';
        if($view==='presets')self::renderTotemPresets($displays,$rooms);else self::renderTotems($displays,$rooms);
        echo '</div>';
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $action = sanitize_text_field($_GET['action'] ?? '');

        if ($action === 'new') {
            $rooms = [];

            if (class_exists('\\HMD\\Modules\\Rooms\\RoomRepository')) {
                $roomRepository = new \HMD\Modules\Rooms\RoomRepository();
                $rooms = $roomRepository->getAll();
            }

            DisplayForm::render($rooms);
            return;
        }

        if ($action === 'edit') {
            $rooms = [];

            if (class_exists('\\HMD\\Modules\\Rooms\\RoomRepository')) {
                $roomRepository = new \HMD\Modules\Rooms\RoomRepository();
                $rooms = $roomRepository->getAll();
            }

            $repo = new DisplayRepository();
            $display = $repo->getById(absint($_GET['id'] ?? 0));

            DisplayForm::renderEdit($display, $rooms);
            return;
        }

        $repo = new DisplayRepository();
        $displays = $repo->getAll();

        // Shared Rooms collection for Inventory and Current Operations.
        $rooms = [];
        if (class_exists('\\HMD\\Modules\\Rooms\\RoomRepository')) {
            $roomRepository = new \HMD\Modules\Rooms\RoomRepository();
            $loadedRooms = $roomRepository->getAll();
            $rooms = is_array($loadedRooms) ? $loadedRooms : [];
        }

        $templateMap=[]; if(class_exists('\\HMD\\Modules\\Templates\\TemplateService')){ foreach(\HMD\Modules\Templates\TemplateService::all() as $tpl){ $templateMap[(string)$tpl['id']]=$tpl['name']; } }
        $roomMap=[]; foreach($rooms as $room){ $roomMap[(int)$room['id']]=$room['name']; }

        echo '<div class="wrap hmd-admin-ui">';
        echo '<div class="hmd-page-title"><div><span class="hmd-ui-eyebrow">HMDisplay</span><h1>Displays</h1><p>Pantallas físicas, asignaciones y acceso público.</p></div><a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=hmd-displays&action=new')) . '">+ Nuevo Display</a></div>';
        $view=sanitize_key($_GET['view']??'');
        echo '<div class="hmd-display-viewbar"><a class="'.($view===''?'is-active':'').'" href="'.esc_url(admin_url('admin.php?page=hmd-displays')).'">Inventario</a><a class="'.($view==='operations'?'is-active':'').'" href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=operations')).'">Operación actual</a><a class="'.($view==='groups'?'is-active':'').'" href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=groups')).'">Grupos & Zonas</a></div>';
        if($view==='operations'){ self::renderOperations($displays,$rooms); echo '</div>'; return; }
        if($view==='groups'){ self::renderGroups($displays); echo '</div>'; return; }
        if($view==='totems'){ self::renderTotems($displays,$rooms); echo '</div>'; return; }
        if($view==='totem-presets'){ self::renderTotemPresets($displays,$rooms); echo '</div>'; return; }
        echo '<div class="hmd-admin-table"><table class="widefat striped">';
        echo '<thead><tr><th>Display</th><th>Tipo / Sala</th><th>Formato</th><th>Template base</th><th>Grupos</th><th>Activo ahora / Próximo cambio</th><th>Acceso</th><th>Estado</th><th>Acciones</th></tr></thead>';
        echo '<tbody>';

        foreach ($displays as $display) {
            echo '<tr>';
            echo '<td><strong>'.esc_html($display['name']??'').'</strong><br><code class="hmd-uid-code">'.esc_html($display['uid']??'').'</code></td>';
            echo '<td><span class="hmd-pill">'.esc_html(($display['display_type']??'room')==='totem'?'Tótem':'Sala').'</span><br><small>'.esc_html($roomMap[(int)($display['room_id']??0)]??'Sin sala').'</small></td>';
            echo '<td>'.esc_html(($display['orientation']??'horizontal')==='vertical'?'Vertical':'Horizontal').'<br><small>'.esc_html($display['resolution']??'').'</small></td>';
            echo '<td>'.esc_html($templateMap[(string)($display['template_id']??'')]??'—').'</td>';
            $displayGroups=DisplayGroupService::groupsForDisplay((int)$display['id']);echo '<td>'.($displayGroups?esc_html(implode(' · ',array_column($displayGroups,'name'))):'<span class="hmd-muted">—</span>').'</td>';
            $resolved=class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')?TemplateScheduleService::resolve($display):['template_id'=>(string)($display['template_id']??''),'source'=>'base','rule'=>'Template base'];
            $nextChange=class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')?TemplateScheduleService::nextChange($display):'—';
            echo '<td><strong>'.esc_html($templateMap[(string)$resolved['template_id']]??'—').'</strong><br><small>'.esc_html($resolved['source']==='schedule'?'Programado: '.$resolved['rule']:'Template base').' · Próximo: '.esc_html($nextChange).'</small></td>';
            $publicUrl=\HMD\Modules\Renderer\PublicRenderer::url((string)($display['uid']??''));echo '<td><a href="'.esc_url($publicUrl).'" target="_blank" rel="noopener">Abrir Display ↗</a></td>';
            echo '<td><span class="hmd-pill '.(($display['status']??'')==='active'?'is-active':'').'">'.esc_html(($display['status']??'')==='active'?'Activo':'Inactivo').'</span></td>';
            echo '<td><div class="hmd-row-actions"><a href="'.esc_url(admin_url('admin.php?page=hmd-displays&action=edit&id='.absint($display['id']))).'">Editar</a><a class="delete" onclick="return confirm(\'¿Eliminar este Display?\');" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=hmd_delete_display&id='.absint($display['id'])), 'hmd_delete_display')).'">Eliminar</a></div></td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</div>';
    }

    public static function delete(): void
    {
        check_admin_referer('hmd_delete_display');
        (new DisplayRepository())->delete(absint($_GET['id'] ?? 0));
        wp_safe_redirect(admin_url('admin.php?page=hmd-displays'));
        exit;
    }

    public static function update(): void
    {
        check_admin_referer('hmd_update_display');

        $displayId=absint($_POST['id'] ?? 0);
        (new DisplayRepository())->update($displayId,$_POST);
        if(class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')) TemplateScheduleService::save($displayId,$_POST['schedule']??[]); if(class_exists('\\HMD\\Modules\\Displays\\TotemProfileService')) TotemProfileService::save($displayId,(array)($_POST['totem_profile']??[]));

        wp_safe_redirect(admin_url('admin.php?page=hmd-displays'));
        exit;
    }

    public static function save(): void
    {
        check_admin_referer('hmd_save_display');

        $service = new DisplayService();
        $repo = new DisplayRepository();

        $data = $service->validate($_POST);

        if (empty($data['uid'])) {
            $data['uid'] = $repo->generateUid();
        }

        $repo->create($data); $created=$repo->getByUid((string)$data['uid']); if($created&&class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')) TemplateScheduleService::save((int)$created['id'],$_POST['schedule']??[]); if($created&&class_exists('\\HMD\\Modules\\Displays\\TotemProfileService')) TotemProfileService::save((int)$created['id'],(array)($_POST['totem_profile']??[]));

        wp_safe_redirect(admin_url('admin.php?page=hmd-displays'));
        exit;
    }

    public static function saveGroup():void{
        check_admin_referer('hmd_save_display_group');if(!current_user_can('manage_options'))wp_die('No autorizado.');
        DisplayGroupService::save((string)($_POST['group_id']??''),(string)($_POST['name']??''),(array)($_POST['display_ids']??[]));
        wp_safe_redirect(admin_url('admin.php?page=hmd-displays&view=groups'));exit;
    }
    public static function deleteGroup():void{
        check_admin_referer('hmd_delete_display_group');if(!current_user_can('manage_options'))wp_die('No autorizado.');
        DisplayGroupService::delete((string)($_GET['group_id']??''));wp_safe_redirect(admin_url('admin.php?page=hmd-displays&view=groups'));exit;
    }
    private static function renderGroups(array $displays):void{
        $groups=DisplayGroupService::all();$editId=sanitize_key($_GET['group_id']??'');$editing=null;foreach($groups as $g)if((string)$g['id']===$editId)$editing=$g;
        echo '<section class="hmd-groups"><div class="hmd-groups-head"><div><span class="hmd-ui-eyebrow">DISPLAY GROUPS</span><h2>Grupos & Zonas</h2><p>Organiza pantallas sin modificar su UID, URL ni asignación física.</p></div></div><div class="hmd-groups-layout"><div class="hmd-ops-card"><div class="hmd-ops-head"><h3>'.($editing?'Editar grupo':'Nuevo grupo').'</h3></div><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="hmd-group-form"><input type="hidden" name="action" value="hmd_save_display_group"><input type="hidden" name="group_id" value="'.esc_attr($editing['id']??'').'">';wp_nonce_field('hmd_save_display_group');
        echo '<label>Nombre del grupo<input required type="text" name="name" value="'.esc_attr($editing['name']??'').'" placeholder="Ej. Level 1 · Meeting Rooms"></label><fieldset><legend>Displays</legend><div class="hmd-group-checks">';
        $selected=array_map('intval',$editing['display_ids']??[]);foreach($displays as $d)echo '<label><input type="checkbox" name="display_ids[]" value="'.(int)$d['id'].'" '.checked(in_array((int)$d['id'],$selected,true),true,false).'><span><strong>'.esc_html($d['name']).'</strong><small>'.esc_html($d['uid']).'</small></span></label>';
        echo '</div></fieldset><div><button class="button button-primary" type="submit">'.($editing?'Guardar cambios':'Crear grupo').'</button>'.($editing?' <a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=groups')).'">Cancelar</a>':'').'</div></form></div><div class="hmd-ops-card"><div class="hmd-ops-head"><h3>Grupos configurados</h3><span>'.count($groups).'</span></div>';
        if(!$groups)echo '<div class="hmd-ops-empty">Todavía no hay grupos creados.</div>';else echo '<div class="hmd-group-list">';
        foreach($groups as $g){$names=[];foreach($displays as $d)if(in_array((int)$d['id'],array_map('intval',$g['display_ids']??[]),true))$names[]=$d['name'];$del=wp_nonce_url(admin_url('admin-post.php?action=hmd_delete_display_group&group_id='.rawurlencode($g['id'])),'hmd_delete_display_group');echo '<div class="hmd-group-row"><div><strong>'.esc_html($g['name']).'</strong><span>'.count($names).' Displays</span><small>'.esc_html($names?implode(' · ',$names):'Sin Displays asignados').'</small></div><div><a href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=groups&group_id='.rawurlencode($g['id']))).'">Editar</a><a class="delete" onclick="return confirm(\'¿Eliminar este grupo?\')" href="'.esc_url($del).'">Eliminar</a></div></div>';}if($groups)echo '</div>';
        echo '</div></div></section>';
    }


    public static function saveTotemPreset():void{check_admin_referer('hmd_save_totem_preset');if(!current_user_can('manage_options'))wp_die('No autorizado.');TotemPresetService::save((string)($_POST['preset_id']??''),(string)($_POST['name']??''),(array)($_POST['profile']??[]));wp_safe_redirect(admin_url('admin.php?page=hmd-smart-totems&view=presets'));exit;}
    public static function deleteTotemPreset():void{check_admin_referer('hmd_delete_totem_preset');if(!current_user_can('manage_options'))wp_die('No autorizado.');TotemPresetService::delete((string)($_GET['preset_id']??''));wp_safe_redirect(admin_url('admin.php?page=hmd-smart-totems&view=presets'));exit;}
    private static function renderTotems(array $displays,array $rooms):void{
        $totems=array_values(array_filter($displays,fn($d)=>(($d['display_type']??'room')==='totem')));
        $roomMap=[];foreach($rooms as $r)$roomMap[(int)$r['id']]=$r;
        $presets=class_exists('\\HMD\\Modules\\Displays\\TotemPresetService')?TotemPresetService::all():[];$presetMap=[];foreach($presets as $pr)$presetMap[$pr['id']]=$pr['name'];
        $groups=[];
        foreach($totems as $d){
            $id=(int)$d['id'];$p=TotemProfileService::get($id);$rows=class_exists('\\HMD\\Modules\\Meetings\\MeetingRepository')?\HMD\Modules\Meetings\MeetingRepository::directoryForTotem($id,$p):[];
            $level='Sin Level';$rid=(int)($d['room_id']??0);if($rid&&isset($roomMap[$rid]))$level=trim((string)($roomMap[$rid]['level']??''))?:trim((string)($roomMap[$rid]['location']??''))?:'Sin Level';
            if($level==='Sin Level'&&!empty($p['room_ids'])){foreach((array)$p['room_ids'] as $prid){if(isset($roomMap[(int)$prid])){$candidate=trim((string)($roomMap[(int)$prid]['level']??''));if($candidate!==''){$level=$candidate;break;}}}}
            $now=\HMD\Modules\Meetings\MeetingRepository::hotelNow();$nowName='—';$nextName='—';foreach($rows as $r){if($now>=(string)$r['starts_at']&&$now<(string)$r['ends_at']&&$nowName==='—')$nowName=(string)$r['name'];elseif((string)$r['starts_at']>$now&&$nextName==='—')$nextName=(string)$r['name'];}
            $per=max(1,(int)($p['per_page']??6));$pages=max(1,(int)ceil(count($rows)/$per));
            $groups[$level][]=[$d,$p,$rows,$nowName,$nextName,$pages];
        }
        uksort($groups,'strnatcasecmp');
        echo '<section class="hmd-totem-center"><div class="hmd-ops-control-head"><div><span class="hmd-ui-eyebrow">SMART TOTEM CONTROL CENTER</span><h2>Operación de tótems</h2><p>Supervisión por Level, contenido actual y acceso rápido. La identidad física continúa gestionándose en Displays.</p></div><div><span class="hmd-pill is-active">'.count($totems).' tótems</span> <a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=hmd-smart-totems&view=presets')).'">Presets</a></div></div>';
        if(!$totems){echo '<div class="hmd-ops-empty">No hay tótems configurados.</div></section>';return;}
        foreach($groups as $level=>$items){echo '<div class="hmd-totem-level-group"><div class="hmd-totem-level-head"><h3>'.esc_html($level).'</h3><span>'.count($items).' tótem'.(count($items)===1?'':'s').'</span></div><div class="hmd-totem-center-grid">';
            foreach($items as [$d,$p,$rows,$nowName,$nextName,$pages]){
                $id=(int)$d['id'];$url=\HMD\Modules\Renderer\PublicRenderer::url((string)$d['uid']);$filter=$p['room_ids']?'Rooms seleccionadas':($p['group_ids']?'Display Groups':'Todo el hotel');$active=(($d['status']??'active')==='active');
                echo '<article class="hmd-ops-card hmd-totem-center-card"><div class="hmd-ops-card-body"><div class="hmd-ops-card-title"><div><h3>'.esc_html($d['name']).'</h3><code>'.esc_html($d['uid']).'</code></div><div><span class="hmd-pill '.($active?'is-active':'').'">'.($active?'ONLINE':'INACTIVO').'</span> <span class="hmd-pill">'.esc_html(strtoupper($p['mode'])).'</span></div></div>';
                echo '<div class="hmd-totem-center-stats"><span><strong>'.count($rows).'</strong><small>Reuniones</small></span><span><strong>'.$pages.'</strong><small>Páginas</small></span><span><strong>'.(int)$p['page_seconds'].'s</strong><small>Rotación</small></span></div>';
                echo '<div class="hmd-totem-live"><div><small>NOW</small><strong>'.esc_html($nowName).'</strong></div><div><small>NEXT</small><strong>'.esc_html($nextName).'</strong></div></div>';
                echo '<div class="hmd-ops-now"><small>PRESET / ALCANCE</small><strong>'.esc_html($presetMap[$p['preset_id']??'']??'Configuración individual').'</strong><span>'.esc_html($filter).($p['group_level']?' · Level':'').' · '.esc_html($p['sort']??'time').'</span></div>';
                echo '<div class="hmd-ops-card-actions"><a class="button button-primary" target="_blank" rel="noopener" href="'.esc_url($url).'">Preview ↗</a><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays&action=edit&id='.$id.'&from=smart-totems')).'">Configurar</a><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays&action=edit&id='.$id)).'">Display físico</a></div></div></article>';
            }
            echo '</div></div>';
        }
        echo '</section>';
    }
    private static function renderTotemPresets(array $displays,array $rooms):void{$presets=TotemPresetService::all();$groups=class_exists('\\HMD\\Modules\\Displays\\DisplayGroupService')?DisplayGroupService::all():[];$edit=sanitize_key($_GET['preset_id']??'');$current=$edit?TotemPresetService::get($edit):null;$p=$current['profile']??['mode'=>'directory','room_ids'=>[],'group_ids'=>[],'hide_ended'=>1,'lead_minutes'=>1440,'limit'=>12,'sort'=>'time','group_level'=>0,'wayfinding'=>1,'per_page'=>6,'page_seconds'=>8,'empty_state'=>'information'];echo '<section class="hmd-groups"><div class="hmd-groups-head"><div><span class="hmd-ui-eyebrow">TOTEM PRESETS</span><h2>Perfiles reutilizables</h2><p>Define configuraciones que pueden asignarse a varios tótems.</p></div></div><div class="hmd-groups-layout"><div class="hmd-ops-card"><div class="hmd-ops-head"><h3>'.($current?'Editar Preset':'Nuevo Preset').'</h3></div><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="hmd-group-form"><input type="hidden" name="action" value="hmd_save_totem_preset"><input type="hidden" name="preset_id" value="'.esc_attr($current['id']??'').'">';wp_nonce_field('hmd_save_totem_preset');echo '<label>Nombre<input required name="name" value="'.esc_attr($current['name']??'').'" placeholder="Ej. Lobby General"></label><div class="hmd-editor-fields"><label><span>Modo</span><select name="profile[mode]"><option value="directory"'.selected($p['mode'],'directory',false).'>Directory</option><option value="information"'.selected($p['mode'],'information',false).'>Information</option><option value="hybrid"'.selected($p['mode'],'hybrid',false).'>Hybrid</option></select></label><label><span>Título</span><input type="text" name="profile[directory_title]" value="'.esc_attr($p['directory_title']??'TODAY’S MEETINGS').'"></label><label><span>Wayfinding</span><select name="profile[wayfinding_style]"><option value="arrow"'.selected(($p['wayfinding_style']??'arrow'),'arrow',false).'>Level + flecha</option><option value="level"'.selected(($p['wayfinding_style']??'arrow'),'level',false).'>Solo Level</option><option value="compact"'.selected(($p['wayfinding_style']??'arrow'),'compact',false).'>Compacto</option></select></label><label><span>Transición</span><select name="profile[transition]"><option value="fade"'.selected(($p['transition']??'fade'),'fade',false).'>Fade</option><option value="slide"'.selected(($p['transition']??'fade'),'slide',false).'>Slide</option><option value="none"'.selected(($p['transition']??'fade'),'none',false).'>Sin transición</option></select></label><label><span>Máx. reuniones</span><input type="number" name="profile[limit]" min="1" max="50" value="'.(int)$p['limit'].'"></label><label><span>Por página</span><input type="number" name="profile[per_page]" min="1" max="20" value="'.(int)$p['per_page'].'"></label><label><span>Rotación (seg)</span><input type="number" name="profile[page_seconds]" min="2" max="120" value="'.(int)$p['page_seconds'].'"></label><label><span>Antelación (min)</span><input type="number" name="profile[lead_minutes]" min="0" max="1440" value="'.(int)$p['lead_minutes'].'"></label><label><span>Orden</span><select name="profile[sort]"><option value="time"'.selected($p['sort'],'time',false).'>Hora</option><option value="room"'.selected($p['sort'],'room',false).'>Sala</option></select></label><label class="hmd-check-line"><input type="checkbox" name="profile[hide_ended]" value="1"'.checked(!empty($p['hide_ended']),true,false).'><span>Ocultar finalizadas</span></label><label class="hmd-check-line"><input type="checkbox" name="profile[wayfinding]" value="1"'.checked(!empty($p['wayfinding']),true,false).'><span>Wayfinding</span></label><label class="hmd-check-line"><input type="checkbox" name="profile[group_level]" value="1"'.checked(!empty($p['group_level']),true,false).'><span>Agrupar por Level</span></label></div><fieldset><legend>Rooms</legend><div class="hmd-group-checks">';foreach($rooms as $r)echo '<label><input type="checkbox" name="profile[room_ids][]" value="'.(int)$r['id'].'"'.checked(in_array((int)$r['id'],array_map('intval',$p['room_ids']),true),true,false).'><span><strong>'.esc_html($r['name']).'</strong><small>'.esc_html($r['location']??'').'</small></span></label>';echo '</div></fieldset><fieldset><legend>Display Groups</legend><div class="hmd-group-checks">';foreach($groups as $g)echo '<label><input type="checkbox" name="profile[group_ids][]" value="'.esc_attr($g['id']).'"'.checked(in_array((string)$g['id'],(array)$p['group_ids'],true),true,false).'><span><strong>'.esc_html($g['name']).'</strong></span></label>';echo '</div></fieldset><button class="button button-primary" type="submit">'.($current?'Guardar Preset':'Crear Preset').'</button></form></div><div class="hmd-ops-card"><div class="hmd-ops-head"><h3>Presets</h3><span>'.count($presets).'</span></div><div class="hmd-group-list">';foreach($presets as $pr){$used=0;foreach($displays as $d)if(($d['display_type']??'room')==='totem'&&(TotemProfileService::get((int)$d['id'])['preset_id']??'')===$pr['id'])$used++;$del=wp_nonce_url(admin_url('admin-post.php?action=hmd_delete_totem_preset&preset_id='.rawurlencode($pr['id'])),'hmd_delete_totem_preset');echo '<div class="hmd-group-row"><div><strong>'.esc_html($pr['name']).'</strong><span>'.esc_html(strtoupper($pr['profile']['mode'])).' · '.$used.' tótems</span></div><div><a href="'.esc_url(admin_url('admin.php?page=hmd-smart-totems&view=presets&preset_id='.rawurlencode($pr['id']))).'">Editar</a><a class="delete" onclick="return confirm(\'¿Eliminar este Preset?\')" href="'.esc_url($del).'">Eliminar</a></div></div>';}if(!$presets)echo '<div class="hmd-ops-empty">Todavía no hay Presets.</div>';echo '</div></div></div></section>';}
    private static function renderOperations(array $displays,array $rooms):void{
        $displayGroups=DisplayGroupService::all();$groupsByDisplay=[];foreach($displayGroups as $dg)foreach(($dg['display_ids']??[]) as $did)$groupsByDisplay[(int)$did][]=$dg;
        $roomMap=[];foreach($rooms as $r)$roomMap[(int)$r['id']]=$r;
        $templateMap=[];if(class_exists('\\HMD\\Modules\\Templates\\TemplateService'))foreach(\HMD\Modules\Templates\TemplateService::all() as $tpl)$templateMap[(string)$tpl['id']]=$tpl['name'];

        $groups=[];
        foreach($displays as $d){
            $room=$roomMap[(int)($d['room_id']??0)]??null;
            $location=trim((string)($room['location']??''));
            $group='Sin ubicación';
            if($location!==''){
                if(preg_match('/\b(?:level|nivel|planta|floor)\s*[-:]?\s*([A-Za-z0-9]+)/iu',$location,$m)) $group='Level '.strtoupper($m[1]);
                else {$parts=preg_split('/[·|,—-]/u',$location);$group=trim((string)($parts[0]??$location));}
            }
            $groups[$group][]=$d;
        }
        uksort($groups,function($a,$b){
            if($a==='Sin ubicación')return 1;if($b==='Sin ubicación')return -1;
            return strnatcasecmp($a,$b);
        });

        echo '<div class="hmd-display-viewbar"><a href="'.esc_url(admin_url('admin.php?page=hmd-displays')).'">Inventario</a><a class="is-active" href="'.esc_url(admin_url('admin.php?page=hmd-displays&view=operations')).'">Operación actual</a></div>';
        echo '<section class="hmd-ops-control">';
        $opsCounts=['live'=>0,'idle'=>0,'totem'=>0,'off'=>0];
        foreach($displays as $od){$oid=(int)$od['id'];$active=(($od['status']??'active')==='active');$totem=(($od['display_type']??'room')==='totem');$live=$active&&!$totem&&class_exists('\\HMD\\Modules\\Meetings\\MeetingRepository')&&\HMD\Modules\Meetings\MeetingRepository::activeForDisplay($oid);$opsCounts[!$active?'off':($totem?'totem':($live?'live':'idle'))]++;}
        echo '<div class="hmd-ops-control-head"><div><span class="hmd-ui-eyebrow">CONTROL CENTER</span><h2>Operación de pantallas</h2><p>Supervisión visual de Displays agrupados por ubicación.</p></div><div class="hmd-ops-kpis"><span><strong>'.count($displays).'</strong> Displays</span><span><strong>'.$opsCounts['live'].'</strong> En reunión</span><span><strong>'.$opsCounts['idle'].'</strong> Reposo</span><span><strong>'.$opsCounts['off'].'</strong> Inactivos</span></div></div>';
        echo '<div class="hmd-ops-filters"><label class="hmd-ops-search">Buscar<input type="search" id="hmd-ops-search" placeholder="Display, sala o ubicación…"></label><label>Ubicación<select id="hmd-ops-location"><option value="">Todas</option>';foreach(array_keys($groups) as $g)echo '<option value="'.esc_attr(sanitize_title($g)).'">'.esc_html($g).'</option>';echo '</select></label><label>Grupo<select id="hmd-ops-display-group"><option value="">Todos</option>';foreach($displayGroups as $dg)echo '<option value="'.esc_attr($dg['id']).'">'.esc_html($dg['name']).'</option>';echo '</select></label><label>Estado<select id="hmd-ops-state"><option value="">Todos</option><option value="live">En reunión</option><option value="idle">En reposo</option><option value="totem">Tótem</option><option value="off">Inactivo</option></select></label><label>Orden<select id="hmd-ops-sort"><option value="name">Display A–Z</option><option value="room">Sala A–Z</option><option value="state">Estado</option></select></label><div class="hmd-ops-view-toggle" role="group" aria-label="Vista"><button type="button" class="button is-active" data-ops-view="detailed">Detallada</button><button type="button" class="button" data-ops-view="compact">Compacta</button></div><button type="button" class="button" id="hmd-ops-refresh">Actualizar previews</button></div>';

        if(!$displays){echo '<div class="hmd-ops-empty">No hay Displays configurados.</div></section>';return;}

        foreach($groups as $group=>$items){
            $gid=sanitize_title($group);
            echo '<section class="hmd-ops-group" data-ops-group="'.esc_attr($gid).'"><header class="hmd-ops-group-head"><div><span class="hmd-ops-level">'.esc_html($group).'</span><small data-group-total>'.count($items).' '.(count($items)===1?'Display':'Displays').'</small></div><div class="hmd-ops-group-stats"><span><b data-group-live>0</b> reunión</span><span><b data-group-idle>0</b> reposo</span><span><b data-group-off>0</b> inactivos</span></div></header><div class="hmd-ops-grid">';
            foreach($items as $d){
                $id=(int)$d['id'];$isTotem=(($d['display_type']??'room')==='totem');$isActive=(($d['status']??'active')==='active');
                $current=class_exists('\\HMD\\Modules\\Meetings\\MeetingRepository')?\HMD\Modules\Meetings\MeetingRepository::activeForDisplay($id):null;
                $upcoming=class_exists('\\HMD\\Modules\\Meetings\\MeetingRepository')?\HMD\Modules\Meetings\MeetingRepository::upcomingForDisplay($id,3):[];$next=$upcoming[0]??null;
                $url=class_exists('\\HMD\\Modules\\Renderer\\PublicRenderer')?\HMD\Modules\Renderer\PublicRenderer::url((string)($d['uid']??'')):'';
                $stateKey=!$isActive?'off':($isTotem?'totem':($current?'live':'idle'));
                $state=!$isActive?'Inactivo':($isTotem?'Tótem':($current?'En reunión':'En reposo'));
                $room=$roomMap[(int)($d['room_id']??0)]??null;
                $baseTemplate=$templateMap[(string)($d['template_id']??'')]??(($d['template_id']??'')?:'Sin Template');
                if(class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')){$resolved=TemplateScheduleService::resolve($d);$activeTemplate=$templateMap[(string)($resolved['template_id']??'')]??($resolved['template_id']??$baseTemplate);}else $activeTemplate=$baseTemplate;

                $searchText=strtolower(trim(($d['name']??'').' '.($room['name']??'').' '.($room['location']??'').' '.($d['uid']??'')));
                $cardGroups=$groupsByDisplay[$id]??[];$cardGroupIds=implode(' ',array_map(fn($g)=>(string)$g['id'],$cardGroups));$searchText.=' '.implode(' ',array_column($cardGroups,'name'));
                echo '<article class="hmd-ops-card" data-ops-state="'.esc_attr($stateKey).'" data-ops-groups="'.esc_attr($cardGroupIds).'" data-ops-name="'.esc_attr(strtolower((string)($d['name']??''))).'" data-ops-room="'.esc_attr(strtolower((string)($room['name']??''))).'" data-ops-search="'.esc_attr($searchText).'">';
                echo '<div class="hmd-ops-preview '.(($d['orientation']??'horizontal')==='vertical'?'is-vertical':'is-horizontal').'">';
                if($url&&$isActive){$previewUrl=add_query_arg('hmd_preview','1',$url);echo '<div class="hmd-ops-preview-stage"><iframe loading="lazy" tabindex="-1" scrolling="no" title="Preview '.esc_attr($d['name']??'Display').'" data-preview-src="'.esc_url($previewUrl).'" src="'.esc_url($previewUrl).'"></iframe></div>';}
                else echo '<div class="hmd-ops-preview-off"><span>DISPLAY</span><small>'.esc_html($isActive?'Preview no disponible':'Inactivo').'</small></div>';
                echo '<span class="hmd-ops-preview-badge '.esc_attr($stateKey).'">'.esc_html($state).'</span></div>';
                echo '<div class="hmd-ops-card-body"><div class="hmd-ops-card-title"><div><h3>'.esc_html($d['name']??'Display').'</h3><code>'.esc_html($d['uid']??'').'</code></div><span>'.esc_html($d['resolution']??'').'</span></div>';
                echo '<div class="hmd-ops-card-meta"><span><small>SALA</small><strong>'.esc_html($room['name']??'Sin sala').'</strong></span><span><small>UBICACIÓN</small><strong>'.esc_html(($room['location']??'')?:'Sin ubicación').'</strong></span><span><small>TEMPLATE ACTIVO</small><strong>'.esc_html($activeTemplate).'</strong></span></div>';
                if($current){$roomsNow=\HMD\Modules\Meetings\MeetingRepository::roomNames((int)$current['id']);echo '<div class="hmd-ops-now is-live"><small>MOSTRANDO AHORA</small><strong>'.esc_html($current['name']).'</strong><span>'.esc_html($current['company']?:'—').' · '.esc_html($roomsNow?implode(' · ',$roomsNow):'Sin sala').' · hasta '.esc_html(substr($current['ends_at'],11,5)).'</span></div>';}
                else {if($isTotem&&class_exists('\\HMD\\Modules\\Displays\\TotemProfileService')){$tp=TotemProfileService::get($id);$presetName='Configuración individual';if(!empty($tp['preset_id'])&&class_exists('\\HMD\\Modules\\Displays\\TotemPresetService')){$tpr=TotemPresetService::get($tp['preset_id']);if($tpr)$presetName=$tpr['name'];}$totemRows=class_exists('\\HMD\\Modules\\Meetings\\MeetingRepository')?\HMD\Modules\Meetings\MeetingRepository::directoryForTotem($id,$tp):[];echo '<div class="hmd-ops-now is-totem"><small>SMART TOTEM · '.esc_html(strtoupper($tp['mode'])).'</small><strong>'.esc_html($presetName).'</strong><span>'.count($totemRows).' reuniones · '.(int)$tp['per_page'].' por página · '.(int)$tp['page_seconds'].'s</span></div>';}else echo '<div class="hmd-ops-now"><small>MOSTRANDO AHORA</small><strong>'.esc_html($isActive?'Template de reposo':'Display inactivo').'</strong><span>'.esc_html($activeTemplate).'</span></div>';}
                if($next){
                    $nextRooms=$next['room_names']??[];
                    echo '<div class="hmd-ops-next"><small>PRÓXIMA REUNIÓN</small><strong>'.esc_html(substr($next['starts_at'],11,5).' · '.$next['name']).'</strong><span>'.esc_html(($next['company']?:'—').' · '.($nextRooms?implode(' · ',$nextRooms):'Sin sala')).'</span></div>';
                }else{
                    echo '<div class="hmd-ops-next is-empty"><small>PRÓXIMA REUNIÓN</small><strong>Sin próximas reuniones programadas</strong></div>';
                }
                if($upcoming){
                    echo '<details class="hmd-ops-agenda"><summary>Ver próximas reuniones <span>'.count($upcoming).'</span></summary><div class="hmd-ops-agenda-list">';
                    $nowDate=substr(\HMD\Modules\Meetings\MeetingRepository::hotelNow(),0,10);
                    foreach($upcoming as $u){
                        $date=substr((string)$u['starts_at'],0,10);$dayLabel=$date===$nowDate?'Hoy':date_i18n('D j M',strtotime($date));$uRooms=$u['room_names']??[];
                        echo '<div class="hmd-ops-agenda-item"><div class="hmd-ops-agenda-time"><strong>'.esc_html(substr($u['starts_at'],11,5)).'</strong><span>'.esc_html(substr($u['ends_at'],11,5)).'</span></div><div><small>'.esc_html($dayLabel).'</small><strong>'.esc_html($u['name']).'</strong><span>'.esc_html(($u['company']?:'—').' · '.($uRooms?implode(' · ',$uRooms):'Sin sala')).'</span></div></div>';
                    }
                    echo '</div></details>';
                }
                echo '<div class="hmd-ops-card-actions"><a class="button button-primary" target="_blank" rel="noopener" href="'.esc_url($url).'">Abrir Display ↗</a><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays&action=edit&id='.$id)).'">Configurar</a></div></div></article>';
            }
            echo '</div></section>';
        }
        echo '</section>';
        echo '<script>document.addEventListener("DOMContentLoaded",function(){const root=document.querySelector(".hmd-ops-control"),loc=document.getElementById("hmd-ops-location"),state=document.getElementById("hmd-ops-state"),displayGroup=document.getElementById("hmd-ops-display-group"),search=document.getElementById("hmd-ops-search"),sort=document.getElementById("hmd-ops-sort"),refresh=document.getElementById("hmd-ops-refresh"),viewBtns=[...document.querySelectorAll("[data-ops-view]")];function norm(v){return String(v||"").toLocaleLowerCase()}function updateGroupStats(g){const visible=[...g.querySelectorAll(".hmd-ops-card")].filter(c=>!c.hidden),count=k=>visible.filter(c=>c.dataset.opsState===k).length;const set=(q,v)=>{const e=g.querySelector(q);if(e)e.textContent=v};set("[data-group-total]",visible.length+" "+(visible.length===1?"Display":"Displays"));set("[data-group-live]",count("live"));set("[data-group-idle]",count("idle"));set("[data-group-off]",count("off"))}function sortCards(){document.querySelectorAll(".hmd-ops-grid").forEach(grid=>{[...grid.querySelectorAll(".hmd-ops-card")].sort((a,b)=>{const mode=sort?.value||"name";if(mode==="state"){const rank={live:0,idle:1,totem:2,off:3},d=(rank[a.dataset.opsState]??9)-(rank[b.dataset.opsState]??9);if(d)return d}const key=mode==="room"?"opsRoom":"opsName";return (a.dataset[key]||"").localeCompare(b.dataset[key]||"",undefined,{numeric:true,sensitivity:"base"})}).forEach(c=>grid.appendChild(c))})}function filter(){const q=norm(search?.value).trim();document.querySelectorAll(".hmd-ops-group").forEach(g=>{let visible=0;g.querySelectorAll(".hmd-ops-card").forEach(c=>{const okLoc=!loc.value||g.dataset.opsGroup===loc.value,okState=!state.value||c.dataset.opsState===state.value,okGroup=!displayGroup?.value||String(c.dataset.opsGroups||"").split(" ").includes(displayGroup.value),okSearch=!q||norm(c.dataset.opsSearch).includes(q),show=okLoc&&okState&&okGroup&&okSearch;c.hidden=!show;if(show)visible++});g.hidden=!visible;updateGroupStats(g)});sortCards();setTimeout(scalePreviews,0)}function setView(mode){root?.classList.toggle("is-compact",mode==="compact");viewBtns.forEach(b=>b.classList.toggle("is-active",b.dataset.opsView===mode));try{localStorage.setItem("hmdOpsView",mode)}catch(e){}setTimeout(scalePreviews,0)}loc?.addEventListener("change",filter);state?.addEventListener("change",filter);displayGroup?.addEventListener("change",filter);search?.addEventListener("input",filter);sort?.addEventListener("change",()=>{sortCards()});viewBtns.forEach(b=>b.addEventListener("click",()=>setView(b.dataset.opsView)));function scalePreviews(){document.querySelectorAll(".hmd-ops-preview").forEach(v=>{const f=v.querySelector("iframe"),stage=v.querySelector(".hmd-ops-preview-stage");if(!f||!stage||v.closest("[hidden]"))return;const vertical=v.classList.contains("is-vertical"),w=vertical?1080:1920,h=vertical?1920:1080,scale=Math.min(v.clientWidth/w,v.clientHeight/h);stage.style.width=w+"px";stage.style.height=h+"px";stage.style.transform="translate(-50%,-50%) scale("+scale+")";f.style.width=w+"px";f.style.height=h+"px"})}window.addEventListener("resize",scalePreviews);document.querySelectorAll(".hmd-ops-preview iframe").forEach(f=>f.addEventListener("load",scalePreviews));refresh?.addEventListener("click",()=>{document.querySelectorAll(".hmd-ops-preview iframe").forEach(f=>{const src=f.dataset.previewSrc;if(src){f.src="about:blank";setTimeout(()=>f.src=src,40)}});setTimeout(scalePreviews,100)});let saved="detailed";try{saved=localStorage.getItem("hmdOpsView")||"detailed"}catch(e){}setView(saved);filter()});</script>';
    }

}
