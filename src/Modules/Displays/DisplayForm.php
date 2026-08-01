<?php
namespace HMD\Modules\Displays;

defined('ABSPATH') || exit;

final class DisplayForm
{
    private static function resolutions(): array
    {
        return [
            'horizontal' => [
                '1920x1080' => '1920x1080 Full HD',
                '2560x1440' => '2560x1440 QHD',
                '3840x2160' => '3840x2160 4K UHD',
            ],
            'vertical' => [
                '1080x1920' => '1080x1920 Full HD Vertical',
                '1440x2560' => '1440x2560 QHD Vertical',
                '2160x3840' => '2160x3840 4K Vertical',
            ],
        ];
    }

    private static function renderEditor(array $display, array $rooms, bool $isEdit): void
    {
        $orientation=$display['orientation']??'horizontal';$status=$display['status']??'active';$resolution=$display['resolution']??'1920x1080';$displayType=$display['display_type']??'room';
        $templates=class_exists('\\HMD\\Modules\\Templates\\TemplateService')?\HMD\Modules\Templates\TemplateService::all():[];
        $action=$isEdit?'hmd_update_display':'hmd_save_display';$nonce=$action;
        $uid=(string)($display['uid']??'');
        $publicUrl=($isEdit&&$uid!==''&&class_exists('\\HMD\\Modules\\Renderer\\PublicRenderer'))?\HMD\Modules\Renderer\PublicRenderer::url($uid):'';
        echo'<div class="wrap hmd-admin-ui"><div class="hmd-page-title"><div><span class="hmd-ui-eyebrow">HMDisplay · Displays</span><h1>'.($isEdit?'Editar Display':'Nuevo Display').'</h1><p>Identidad física, ubicación, formato y contenido base de la pantalla.</p></div><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-displays')).'">← Displays</a></div>';
        echo'<form class="hmd-display-editor" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.$action.'">';
        if($isEdit)echo'<input type="hidden" name="id" value="'.absint($display['id']??0).'">';
        wp_nonce_field($nonce);
        echo'<div class="hmd-editor-grid"><main>';
        echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>01</span><div><h2>Identidad física</h2><p>El UID identifica permanentemente esta pantalla.</p></div></div><div class="hmd-editor-fields"><label class="wide"><span>Nombre del Display</span><input type="text" name="name" required value="'.esc_attr($display['name']??'').'" placeholder="Ej. Display Priorat Entrada"></label>';
        echo'<div class="hmd-display-uid"><span>UID</span><strong>'.esc_html($uid!==''?$uid:'Se generará automáticamente al crear el Display').'</strong><small>Las reuniones y asignaciones pueden cambiar sin modificar esta identidad.</small></div>';
        if($publicUrl!=='')echo'<div class="hmd-display-public"><span>URL permanente</span><a href="'.esc_url($publicUrl).'" target="_blank" rel="noopener">Abrir pantalla ↗</a><small>'.esc_html($publicUrl).'</small></div>';
        echo'</div></section>';

        echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>02</span><div><h2>Tipo y ubicación</h2><p>Define el uso físico de esta pantalla.</p></div></div><div class="hmd-display-type-grid">';
        echo'<label class="hmd-display-type"><input type="radio" name="display_type" value="room"'.checked($displayType,'room',false).'><span><strong>Display de sala</strong><small>Muestra reuniones asignadas y Template de reposo.</small></span></label>';
        echo'<label class="hmd-display-type"><input type="radio" name="display_type" value="totem"'.checked($displayType,'totem',false).'><span><strong>Tótem</strong><small>Directorio dinámico y carrusel a pantalla completa.</small></span></label></div>';
        echo'<div class="hmd-editor-fields hmd-display-room-field"><label class="wide"><span>Sala física asociada</span><select name="room_id"><option value="0">— Sin sala —</option>';
        foreach($rooms as $room)echo'<option value="'.(int)$room['id'].'"'.selected((int)($display['room_id']??0),(int)$room['id'],false).'>'.esc_html($room['name']).'</option>';
        echo'</select><small>Para un tótem puede dejarse sin sala si actúa como directorio general.</small></label></div></section>';

        $totemProfile=$isEdit&&class_exists('\\HMD\\Modules\\Displays\\TotemProfileService')?\HMD\Modules\Displays\TotemProfileService::get((int)($display['id']??0)):['mode'=>'directory','room_ids'=>[],'group_ids'=>[],'hide_ended'=>1,'lead_minutes'=>1440,'limit'=>12,'sort'=>'time'];$displayGroups=class_exists('\\HMD\\Modules\\Displays\\DisplayGroupService')?\HMD\Modules\Displays\DisplayGroupService::all():[];
        $totemPresets=class_exists('\\HMD\\Modules\\Displays\\TotemPresetService')?\HMD\Modules\Displays\TotemPresetService::all():[];echo'<section class="hmd-editor-card hmd-totem-profile" data-totem-profile><div class="hmd-editor-card-head"><span>T</span><div><h2>Smart Totem</h2><p>Directorio, información o modo híbrido.</p></div></div><div class="hmd-editor-fields"><label class="wide"><span>Totem Preset</span><select name="totem_profile[preset_id]"><option value="">— Configuración individual —</option>';foreach($totemPresets as $pr)echo'<option value="'.esc_attr($pr['id']).'"'.selected(($totemProfile['preset_id']??''),(string)$pr['id'],false).'>'.esc_html($pr['name']).'</option>';echo'</select><small>El Preset sirve como configuración base del tótem.</small></label><label class="wide"><span>Modo</span><select name="totem_profile[mode]"><option value="directory"'.selected($totemProfile['mode'],'directory',false).'>Directory</option><option value="information"'.selected($totemProfile['mode'],'information',false).'>Information</option><option value="hybrid"'.selected($totemProfile['mode'],'hybrid',false).'>Hybrid</option></select></label><label><span>Máx. reuniones</span><input type="number" min="1" max="50" name="totem_profile[limit]" value="'.(int)$totemProfile['limit'].'"></label><label><span>Antelación (min)</span><input type="number" min="0" max="1440" name="totem_profile[lead_minutes]" value="'.(int)$totemProfile['lead_minutes'].'"></label><label><span>Organización</span><select name="totem_profile[sort]"><option value="time"'.selected($totemProfile['sort'],'time',false).'>Hora</option><option value="room"'.selected($totemProfile['sort'],'room',false).'>Sala</option><option value="location_time"'.selected($totemProfile['sort'],'location_time',false).'>Ubicación → Hora</option><option value="location_room"'.selected($totemProfile['sort'],'location_room',false).'>Ubicación → Sala</option><option value="status_time"'.selected($totemProfile['sort'],'status_time',false).'>Situación → Hora (NOW / NEXT)</option></select><small>El Smart Totem organiza el contenido; el Template controla su aspecto.</small></label><label class="hmd-check-line"><input type="checkbox" name="totem_profile[hide_ended]" value="1"'.checked(!empty($totemProfile['hide_ended']),true,false).'><span>Ocultar finalizadas</span></label><label><span>Reuniones por página</span><input type="number" min="1" max="20" name="totem_profile[per_page]" value="'.(int)($totemProfile['per_page']??6).'"></label><label><span>Rotación de página (seg)</span><input type="number" min="2" max="120" name="totem_profile[page_seconds]" value="'.(int)($totemProfile['page_seconds']??8).'"></label><label class="hmd-check-line"><input type="checkbox" name="totem_profile[wayfinding]" value="1"'.checked(!empty($totemProfile['wayfinding']),true,false).'><span>Mostrar wayfinding / Level</span></label><label class="hmd-check-line"><input type="checkbox" name="totem_profile[group_level]" value="1"'.checked(!empty($totemProfile['group_level']),true,false).'><span>Agrupar por ubicación (Level)</span><small>Automático con Ubicación → … y Situación → Hora.</small></label><label class="wide"><span>Si no hay reuniones</span><select name="totem_profile[empty_state]"><option value="information"'.selected(($totemProfile['empty_state']??'information'),'information',false).'>Mostrar contenido informativo del Template</option><option value="message"'.selected(($totemProfile['empty_state']??'information'),'message',false).'>Mostrar mensaje “No hay reuniones”</option></select></label></div><div class="hmd-totem-filters"><fieldset><legend>Rooms</legend><small>Sin selección = todas.</small><div class="hmd-group-checks">';foreach($rooms as $r)echo'<label><input type="checkbox" name="totem_profile[room_ids][]" value="'.(int)$r['id'].'"'.checked(in_array((int)$r['id'],array_map('intval',$totemProfile['room_ids']),true),true,false).'><span><strong>'.esc_html($r['name']).'</strong><small>'.esc_html($r['location']??'').'</small></span></label>';echo'</div></fieldset><fieldset><legend>Display Groups</legend><small>Filtra por las Rooms de sus Displays.</small><div class="hmd-group-checks">';foreach($displayGroups as $g)echo'<label><input type="checkbox" name="totem_profile[group_ids][]" value="'.esc_attr($g['id']).'"'.checked(in_array((string)$g['id'],(array)$totemProfile['group_ids'],true),true,false).'><span><strong>'.esc_html($g['name']).'</strong><small>'.count($g['display_ids']??[]).' Displays</small></span></label>';echo'</div></fieldset></div></section>';
        echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>03</span><div><h2>Pantalla</h2><p>Orientación y resolución física.</p></div></div><div class="hmd-display-format-grid">';
        echo'<label class="hmd-format-choice"><input type="radio" name="orientation" value="horizontal"'.checked($orientation,'horizontal',false).'><span class="hmd-screen-icon is-horizontal"></span><strong>Horizontal</strong></label>';
        echo'<label class="hmd-format-choice"><input type="radio" name="orientation" value="vertical"'.checked($orientation,'vertical',false).'><span class="hmd-screen-icon is-vertical"></span><strong>Vertical</strong></label></div>';
        echo'<label class="hmd-display-resolution"><span>Resolución</span><select name="resolution" id="hmd_resolution">';
        foreach(self::resolutions() as $type=>$items)foreach($items as $value=>$label)echo'<option data-orientation="'.esc_attr($type).'" value="'.esc_attr($value).'"'.selected($resolution,$value,false).'>'.esc_html($label).'</option>';
        echo'</select></label></section></main><aside>';

        echo'<section class="hmd-editor-card hmd-editor-sticky"><div class="hmd-editor-card-head"><span>04</span><div><h2>Contenido base</h2><p>Template y disponibilidad del Display.</p></div></div><div class="hmd-editor-stack"><label><span>Template de reposo / base</span><select name="template_id"><option value="">— Sin Template —</option>';
        foreach($templates as $tpl)echo'<option value="'.esc_attr($tpl['id']).'"'.selected((string)($display['template_id']??''),(string)$tpl['id'],false).'>'.esc_html($tpl['name']).'</option>';
        echo'</select><small>En Displays de sala aparece cuando no existe una reunión activa. En tótems actúa como diseño base.</small></label>';
        echo'<label><span>Estado</span><select name="status"><option value="active"'.selected($status,'active',false).'>Activo</option><option value="inactive"'.selected($status,'inactive',false).'>Inactivo</option></select></label>'.($isEdit&&$displayType==='totem'?'<a class="button hmd-totem-preview-button" target="_blank" rel="noopener" href="'.esc_url(\HMD\Modules\Renderer\PublicRenderer::url((string)$display['uid'])).'">Preview del tótem ↗</a>':'').'<button class="button button-primary button-hero" type="submit">'.($isEdit?'Guardar cambios':'Crear Display').'</button><a class="button hmd-cancel-button" href="'.esc_url(admin_url('admin.php?page=hmd-displays')).'">Cancelar</a></div></section></aside></div>';
        $rules=$isEdit&&class_exists('\\HMD\\Modules\\Displays\\TemplateScheduleService')?TemplateScheduleService::rules((int)($display['id']??0)):[];
        echo'<section class="hmd-editor-card hmd-schedule-full"><div class="hmd-editor-card-head"><span>05</span><div><h2>Programación de Templates</h2><p>Automatiza el Template base de este Display por día, hora o periodo.</p></div></div><div class="hmd-schedule-editor"><div class="hmd-sch-toolbar"><div><strong>Reglas programadas</strong><small>Si coinciden varias reglas, prevalece la de mayor prioridad.</small></div><button type="button" class="button button-primary" id="hmd-add-schedule">+ Añadir programación</button></div><div id="hmd-schedule-rules" class="hmd-sch-list">';
        foreach($rules as $i=>$r)echo self::scheduleRow((int)$i,$r,$templates);
        echo'</div><template id="hmd-schedule-template">'.self::scheduleRow(999,[],$templates).'</template></div></section></form>';
        echo'<script>document.addEventListener("DOMContentLoaded",function(){const radios=[...document.querySelectorAll(\'input[name="orientation"]\')],res=document.getElementById("hmd_resolution");function syncTotem(){const t=(document.querySelector("input[name=display_type]:checked")||{}).value==="totem";document.querySelectorAll("[data-totem-profile]").forEach(e=>e.hidden=!t)}document.querySelectorAll("input[name=display_type]").forEach(e=>e.addEventListener("change",syncTotem));syncTotem();function sync(){const o=(document.querySelector(\'input[name="orientation"]:checked\')||{}).value||"horizontal";[...res.options].forEach(x=>x.hidden=x.dataset.orientation!==o);if(res.selectedOptions[0]&&res.selectedOptions[0].hidden){const first=[...res.options].find(x=>!x.hidden);if(first)res.value=first.value}}radios.forEach(x=>x.addEventListener("change",sync));sync();const box=document.getElementById("hmd-schedule-rules"),tpl=document.getElementById("hmd-schedule-template"),add=document.getElementById("hmd-add-schedule");if(add&&box&&tpl)add.addEventListener("click",()=>{const i=box.querySelectorAll("[data-schedule-row]").length,html=tpl.innerHTML.replaceAll("schedule[999]","schedule["+i+"]");box.insertAdjacentHTML("beforeend",html)});function scheduleSummary(row){if(!row)return;const out=row.querySelector("[data-schedule-summary]");if(!out)return;const days=[...row.querySelectorAll(".hmd-sch-day input:checked")].map(x=>x.nextElementSibling.textContent);const start=row.querySelector("input[name$=\'[start]\']")?.value||"—";const end=row.querySelector("input[name$=\'[end]\']")?.value||"—";const from=row.querySelector("input[name$=\'[date_from]\']")?.value;const to=row.querySelector("input[name$=\'[date_to]\']")?.value;let ds=days.length===7?"Todos los días":days.length?days.join(" · "):"Sin días";let period=!from&&!to?"Sin fecha límite":(from||"…")+" → "+(to||"…");out.textContent=ds+" · "+start+"–"+end+" · "+period}
function refreshScheduleSummaries(){document.querySelectorAll("[data-schedule-row]").forEach(scheduleSummary)}
refreshScheduleSummaries();
document.addEventListener("change",e=>{const row=e.target.closest?.("[data-schedule-row]");if(row)scheduleSummary(row)});
document.addEventListener("click",e=>{if(e.target.matches("[data-remove-schedule]"))e.target.closest("[data-schedule-row]")?.remove();setTimeout(refreshScheduleSummaries,0)});});</script></div>';
    }
    private static function scheduleRow(int $i,array $r,array $templates):string{
        $days=array_map('intval',(array)($r['days']??[]));
        $o='<article class="hmd-sch-card" data-schedule-row>';
        $o.='<header class="hmd-sch-head"><label class="hmd-sch-toggle"><input type="checkbox" name="schedule['.$i.'][enabled]" value="1"'.checked(!empty($r['enabled']),true,false).'><span class="hmd-sch-toggle-ui"></span><strong>Regla activa</strong></label><label class="hmd-sch-priority"><span>Prioridad</span><input type="number" min="0" max="999" name="schedule['.$i.'][priority]" value="'.esc_attr($r['priority']??10).'"></label></header>';
        $o.='<div class="hmd-sch-grid hmd-sch-main"><label><span>Nombre</span><input type="text" name="schedule['.$i.'][name]" value="'.esc_attr($r['name']??'').'" placeholder="Ej. Desayuno"></label><label><span>Template</span><select name="schedule['.$i.'][template_id]"><option value="">— Seleccionar Template —</option>';
        foreach($templates as $t)$o.='<option value="'.esc_attr($t['id']).'"'.selected((string)($r['template_id']??''),(string)$t['id'],false).'>'.esc_html($t['name']).'</option>';
        $o.='</select></label></div>';
        $o.='<div class="hmd-sch-body"><section><h4>Horario</h4><div class="hmd-sch-pair"><label><span>Inicio</span><input type="time" name="schedule['.$i.'][start]" value="'.esc_attr($r['start']??'08:00').'"></label><label><span>Fin</span><input type="time" name="schedule['.$i.'][end]" value="'.esc_attr($r['end']??'18:00').'"></label></div></section>';
        $o.='<section><h4>Días de la semana</h4><div class="hmd-sch-days">';
        foreach([1=>'L',2=>'M',3=>'X',4=>'J',5=>'V',6=>'S',7=>'D'] as $n=>$d)$o.='<label class="hmd-sch-day"><input type="checkbox" name="schedule['.$i.'][days][]" value="'.$n.'"'.checked(in_array($n,$days,true),true,false).'><span>'.$d.'</span></label>';
        $o.='</div></section>';
        $o.='<section><div class="hmd-sch-title"><h4>Periodo</h4><small>Opcional</small></div><div class="hmd-sch-pair"><label><span>Desde</span><input type="date" name="schedule['.$i.'][date_from]" value="'.esc_attr($r['date_from']??'').'"></label><label><span>Hasta</span><input type="date" name="schedule['.$i.'][date_to]" value="'.esc_attr($r['date_to']??'').'"></label></div></section></div>';
        $o.='<footer class="hmd-sch-footer"><div class="hmd-sch-summary" data-schedule-summary></div><button type="button" class="hmd-sch-delete" data-remove-schedule>Eliminar regla</button></footer></article>';
        return $o;
    }

    public static function render(array $rooms=[]):void{self::renderEditor([], $rooms, false);}
    public static function renderEdit(array $display=[],array $rooms=[]):void{self::renderEditor($display,$rooms,true);}

}
