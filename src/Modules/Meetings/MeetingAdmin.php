<?php
namespace HMD\Modules\Meetings;
use HMD\Modules\Meetings\Application\MeetingService;
defined('ABSPATH')||exit;
final class MeetingAdmin {
 public static function register():void{add_action('admin_menu',[self::class,'menu']);add_action('admin_post_hmd_meeting_save',[self::class,'save']);add_action('admin_post_hmd_meeting_delete',[self::class,'delete']);add_action('admin_post_hmd_meeting_clone',[self::class,'cloneMeeting']);add_action('admin_post_hmd_meeting_bulk_clone',[self::class,'bulkClone']);add_action('admin_post_hmd_meeting_bulk_delete',[self::class,'bulkDelete']);add_action('admin_enqueue_scripts',[self::class,'assets']);add_action('admin_post_hmd_meeting_regenerate_qr',[self::class, 'regenerateQr']);}
 public static function menu():void{add_submenu_page('hmd-dashboard','Reuniones','Reuniones','manage_options','hmd-meetings',[self::class,'render']);}
 public static function assets(string $hook):void{if(strpos($hook,'hmd-meetings')!==false||sanitize_key($_GET['page']??'')==='hmd-meetings')wp_enqueue_media();}
 public static function render():void{if(!current_user_can('manage_options'))return;$action=sanitize_key($_GET['action']??'');if($action==='clone'){self::cloneWizard(MeetingRepository::find(absint($_GET['id']??0)));return;}if(in_array($action,['new','edit'],true)){self::form($action==='edit'?MeetingRepository::find(absint($_GET['id']??0)):null);return;}$rows=MeetingRepository::all();$rooms=[];foreach((new \HMD\Modules\Rooms\RoomRepository())->getAll() as $x)$rooms[(int)$x['id']]=$x['name'];$displays=[];foreach((new \HMD\Modules\Displays\DisplayRepository())->getAll() as $x)$displays[(int)$x['id']]=$x['name'];$templates=[];foreach(\HMD\Modules\Templates\TemplateService::all() as $x)$templates[(string)$x['id']]=$x['name'];echo'<div class="wrap hmd-admin-ui"><div class="hmd-page-title"><div><span class="hmd-ui-eyebrow">HMDisplay</span><h1>Reuniones</h1><p>Programación activa y asignaciones de salas y pantallas.</p></div><a class="button button-primary" href="?page=hmd-meetings&action=new">+ Nueva reunión</a></div>';self::notice();echo'<form id="hmd-meeting-bulk-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmd_meeting_bulk_delete">';wp_nonce_field('hmd_meeting_bulk_delete');echo'<div class="hmd-meeting-bulkbar"><label><input type="checkbox" id="hmd-meeting-select-all"> Seleccionar todas</label><div><span id="hmd-meeting-selected-count">0 seleccionadas</span><button id="hmd-meeting-bulk-delete" class="button" type="submit" disabled>Eliminar seleccionadas</button></div></div><div class="hmd-admin-table"><table class="widefat striped"><thead><tr><th class="check-column"><input type="checkbox" id="hmd-meeting-select-all-head" aria-label="Seleccionar todas"></th><th>Reunión</th><th>Empresa</th><th>Horario</th><th>Salas</th><th>Displays</th><th>Template</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';foreach($rows as $r){$del=wp_nonce_url(admin_url('admin-post.php?action=hmd_meeting_delete&id='.$r['id']),'hmd_meeting_delete_'.$r['id']);echo'<tr><td class="check-column"><input class="hmd-meeting-select" type="checkbox" name="meeting_ids[]" value="'.(int)$r['id'].'" aria-label="Seleccionar '.esc_attr($r['name']).'"></td><td><strong>'.esc_html($r['name']).'</strong></td><td>'.esc_html($r['company']?:'—').'</td><td>'.esc_html(substr($r['starts_at'],0,16)).'<br><small>hasta '.esc_html(substr($r['ends_at'],0,16)).'</small></td><td>'.esc_html(($rn=MeetingRepository::roomNames((int)$r['id']))?implode(', ',$rn):'—').'</td><td>'.esc_html(($dn=MeetingRepository::displayNames((int)$r['id']))?implode(', ',$dn):'—').'</td><td>'.esc_html($templates[(string)$r['template_id']]??'—').'</td><td><span class="hmd-pill '.(($r['status']??'')==='active'?'is-active':'').'">'.esc_html($r['status']).'</span></td><td><div class="hmd-row-actions"><a href="?page=hmd-meetings&action=edit&id='.(int)$r['id'].'">Editar</a><a href="?page=hmd-meetings&action=clone&id='.(int)$r['id'].'">Duplicar</a><a class="delete" href="'.esc_url($del).'">Eliminar</a></div></td></tr>';}echo'</tbody></table></div></form><script>(function(){const form=document.getElementById("hmd-meeting-bulk-form"),boxes=[...document.querySelectorAll(".hmd-meeting-select")],all=document.getElementById("hmd-meeting-select-all"),head=document.getElementById("hmd-meeting-select-all-head"),count=document.getElementById("hmd-meeting-selected-count"),del=document.getElementById("hmd-meeting-bulk-delete");function sync(){const n=boxes.filter(x=>x.checked).length;count.textContent=n+" seleccionada"+(n===1?"":"s");del.disabled=!n;[all,head].forEach(x=>{if(!x)return;x.checked=n>0&&n===boxes.length;x.indeterminate=n>0&&n<boxes.length})}function setAll(v){boxes.forEach(x=>x.checked=v);sync()}all?.addEventListener("change",()=>setAll(all.checked));head?.addEventListener("change",()=>setAll(head.checked));boxes.forEach(x=>x.addEventListener("change",sync));form?.addEventListener("submit",e=>{const n=boxes.filter(x=>x.checked).length;if(!n||!confirm("¿Eliminar definitivamente "+n+" reunión"+(n===1?"":"es")+" seleccionada"+(n===1?"":"s")+"?"))e.preventDefault()});sync()})();</script></div>';}
 private static function notice():void{$n=sanitize_key($_GET['hmd_notice']??'');$m=['name_required'=>'No se guardó: indica el nombre de la reunión.','room_conflict'=>'No se guardó: la sala ya está ocupada durante parte de ese intervalo.','display_conflict'=>'No se guardó: al menos uno de los Displays seleccionados ya está ocupado durante parte de ese intervalo.','display_required'=>'No se guardó: selecciona al menos un Display.','room_required'=>'No se guardó: selecciona al menos una sala.','invalid_interval'=>'No se guardó: la fecha/hora de fin debe ser posterior al inicio.','saved'=>'Reunión guardada correctamente.','cloned'=>'Reunión duplicada. Ajusta nombre, Room y Display y guarda los cambios.','bulk_cloned'=>'Reuniones duplicadas correctamente.','clone_conflict'=>'No se crearon algunas copias porque la Room o el Display ya estaban ocupados en ese horario.','clone_room_required'=>'Selecciona al menos una Room para duplicar.','bulk_deleted'=>'Reuniones seleccionadas eliminadas correctamente.','bulk_delete_empty'=>'Selecciona al menos una reunión para eliminar.'];if(isset($m[$n]))echo'<div class="notice '.(in_array($n,['saved','cloned','bulk_cloned','bulk_deleted'],true)?'notice-success':'notice-error').'"><p>'.esc_html($m[$n]).'</p></div>';}

 public static function bulkDelete():void{
  if(!current_user_can('manage_options'))wp_die('No autorizado');check_admin_referer('hmd_meeting_bulk_delete');
  $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['meeting_ids']??[])))));
  if(!$ids)self::go('bulk_delete_empty');
  foreach($ids as $id)MeetingRepository::delete($id);
  self::go('bulk_deleted');
 }
 private static function cloneWizard(?array $source):void{
  if(!$source){self::go('clone_room_required');}
  $rooms=(new \HMD\Modules\Rooms\RoomRepository())->getAll();$displays=array_values(array_filter((new \HMD\Modules\Displays\DisplayRepository())->getAll(),fn($d)=>(($d['display_type']??'room')==='room')));
  $displayByRoom=[];foreach($displays as $d)if(!empty($d['room_id']))$displayByRoom[(int)$d['room_id']][]=$d;
  echo'<div class="wrap hmd-admin-ui"><div class="hmd-page-title"><div><span class="hmd-ui-eyebrow">HMDisplay · Reuniones</span><h1>Duplicar reunión</h1><p>Crea una copia editable o varias reuniones para distintas salas.</p></div><a class="button" href="?page=hmd-meetings">← Reuniones</a></div>';
  echo'<div class="hmd-clone-source"><span>REUNIÓN ORIGEN</span><strong>'.esc_html($source['name']).'</strong><small>'.esc_html($source['company']?:'—').' · '.esc_html(substr($source['starts_at'],0,16)).' — '.esc_html(substr($source['ends_at'],11,5)).'</small></div>';
  echo'<div class="hmd-clone-grid"><section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>01</span><div><h2>Copia individual</h2><p>Copia todos los datos y abre el editor para cambiar nombre, Room y Display.</p></div></div><div class="hmd-clone-single"><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmd_meeting_clone"><input type="hidden" name="id" value="'.(int)$source['id'].'">';wp_nonce_field('hmd_meeting_clone_'.(int)$source['id']);echo'<button class="button button-primary button-hero" type="submit">Duplicar y editar</button></form></div></section>';
  echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>02</span><div><h2>Duplicación múltiple</h2><p>Una reunión por Room, manteniendo empresa, logo, horario y Template.</p></div></div><form class="hmd-bulk-clone" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmd_meeting_bulk_clone"><input type="hidden" name="id" value="'.(int)$source['id'].'">';wp_nonce_field('hmd_meeting_bulk_clone_'.(int)$source['id']);
  echo'<div class="hmd-editor-fields"><label class="wide"><span>Nombre base</span><input required name="base_name" value="'.esc_attr($source['name']).'"></label><label><span>Generar nombres</span><select name="name_mode"><option value="room">Nombre + Room</option><option value="same">Mismo nombre</option><option value="number">Nombre + numeración</option></select></label><label class="hmd-check-line"><input type="checkbox" name="auto_display" value="1" checked><span>Asignar automáticamente el Display asociado a cada Room</span></label></div><div class="hmd-clone-room-list">';
  foreach($rooms as $room){$rid=(int)$room['id'];$ds=$displayByRoom[$rid]??[];$dn=$ds?implode(' · ',array_column($ds,'name')):'Sin Display asociado';echo'<label class="hmd-clone-room"><input type="checkbox" name="room_ids[]" value="'.$rid.'"><span><strong>'.esc_html($room['name']).'</strong><small>'.esc_html($room['location']??'').' · '.esc_html($dn).'</small></span></label>';}
  echo'</div><button class="button button-primary button-hero" type="submit">Crear reuniones seleccionadas</button></form></section></div></div>';
 }
 public static function cloneMeeting():void{
  if(!current_user_can('manage_options'))wp_die('No autorizado');$id=absint($_POST['id']??0);check_admin_referer('hmd_meeting_clone_'.$id);$src=MeetingRepository::find($id);if(!$src)self::go('clone_room_required');
  $data=$src;$data['name']=sanitize_text_field(($src['name']??'').' - copia');$new=MeetingRepository::save(0,$data);
  wp_safe_redirect(admin_url('admin.php?page=hmd-meetings&action=edit&id='.$new.'&hmd_notice=cloned'));exit;
 }
 public static function bulkClone():void{
  if(!current_user_can('manage_options'))wp_die('No autorizado');$id=absint($_POST['id']??0);check_admin_referer('hmd_meeting_bulk_clone_'.$id);$src=MeetingRepository::find($id);if(!$src)self::go('clone_room_required');
  $roomIds=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['room_ids']??[])))));if(!$roomIds)self::go('clone_room_required');
  $base=sanitize_text_field(wp_unslash($_POST['base_name']??$src['name']));$mode=in_array(($_POST['name_mode']??'room'),['room','same','number'],true)?$_POST['name_mode']:'room';$auto=!empty($_POST['auto_display']);$rooms=(new \HMD\Modules\Rooms\RoomRepository())->getAll();$roomMap=[];foreach($rooms as $r)$roomMap[(int)$r['id']]=$r;$displays=(new \HMD\Modules\Displays\DisplayRepository())->getAll();$byRoom=[];foreach($displays as $d)if((($d['display_type']??'room')==='room')&&!empty($d['room_id'])&&(($d['status']??'active')==='active'))$byRoom[(int)$d['room_id']][]=(int)$d['id'];
  $made=0;$skipped=0;$n=1;foreach($roomIds as $rid){$room=$roomMap[$rid]??null;if(!$room)continue;$displayIds=$auto?($byRoom[$rid]??[]):[];if(!$displayIds){$skipped++;continue;}if(MeetingRepository::conflict($rid,$src['starts_at'],$src['ends_at'])){$skipped++;continue;}$ok=[];foreach($displayIds as $did)if(!MeetingRepository::displayConflict($did,$src['starts_at'],$src['ends_at']))$ok[]=$did;if(!$ok){$skipped++;continue;}$name=$mode==='room'?$base.' - '.$room['name']:($mode==='number'?$base.' '.str_pad((string)$n,2,'0',STR_PAD_LEFT):$base);$data=$src;$data['name']=$name;$data['room_id']=$rid;$data['room_ids']=[$rid];$data['display_id']=$ok[0];$data['display_ids']=$ok;MeetingRepository::save(0,$data);$made++;$n++;}
  self::go($skipped?'clone_conflict':'bulk_cloned');
 }
 private static function form(?array $r):void{
 $tz=new \DateTimeZone((string)apply_filters('hmd_hotel_timezone','Europe/Madrid'));$now=new \DateTimeImmutable('now',$tz);
 $r=$r?:['id'=>0,'name'=>'','company'=>'','company_logo_id'=>0,'room_id'=>0,'room_ids'=>[],'display_id'=>0,'display_ids'=>[],'template_id'=>'','show_in_directory'=>1,'starts_at'=>$now->format('Y-m-d').' 09:00:00','ends_at'=>$now->format('Y-m-d').' 17:00:00','status'=>'active'];
 $rooms=(new \HMD\Modules\Rooms\RoomRepository())->getAll();
 $displays=array_values(array_filter((new \HMD\Modules\Displays\DisplayRepository())->getAll(),fn($d)=>(($d['display_type']??'room')==='room')));
 $templates=\HMD\Modules\Templates\TemplateService::all();
 $selectedRooms=array_map('intval',$r['room_ids']??((int)$r['room_id']?[(int)$r['room_id']]:[]));
 $selectedDisplays=array_map('intval',$r['display_ids']??((int)$r['display_id']?[(int)$r['display_id']]:[]));
 $associatedRooms=[];foreach($displays as $display)if(in_array((int)$display['id'],$selectedDisplays,true)&&!empty($display['room_id']))$associatedRooms[]=(int)$display['room_id'];$associatedRooms=array_values(array_unique($associatedRooms));$autoAssign=!$r['id']||$associatedRooms===$selectedRooms;
 $logo=$r['company_logo_id']?wp_get_attachment_image_url((int)$r['company_logo_id'],'medium'):'';
 $startDate=substr($r['starts_at'],0,10);$startHour=substr($r['starts_at'],11,2);$startMinute=substr($r['starts_at'],14,2);
 $endDate=substr($r['ends_at'],0,10);$endHour=substr($r['ends_at'],11,2);$endMinute=substr($r['ends_at'],14,2);
 echo'<div class="wrap hmd-admin-ui"><div class="hmd-page-title"><div><span class="hmd-ui-eyebrow">HMDisplay · Reuniones</span><h1>'.($r['id']?'Editar reunión':'Nueva reunión').'</h1><p>Configura contenido, salas, pantallas y programación.</p></div><a class="button" href="?page=hmd-meetings">← Reuniones</a></div>';
 self::notice();
 echo'<form class="hmd-meeting-editor" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hmd_meeting_save"><input type="hidden" name="id" value="'.(int)$r['id'].'">';wp_nonce_field('hmd_meeting_save');
 echo'<div class="hmd-editor-grid"><main>';
 echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>01</span><div><h2>Datos de la reunión</h2><p>Información que aparecerá en las pantallas.</p></div></div><div class="hmd-editor-fields"><label class="wide"><span>Nombre de la reunión</span><input class="regular-text" required name="name" value="'.esc_attr($r['name']).'" placeholder="Ej. Annual Leadership Meeting"></label><label><span>Empresa</span><input class="regular-text" name="company" value="'.esc_attr($r['company']).'" placeholder="Nombre de la empresa"></label><div class="hmd-logo-editor"><span>Logo de empresa</span><input type="hidden" id="hmd-company-logo-id" name="company_logo_id" value="'.(int)$r['company_logo_id'].'"><div id="hmd-company-logo-preview" class="hmd-logo-preview">'.($logo?'<img src="'.esc_url($logo).'" alt="">':'<span>Sin logo</span>').'</div><div><button type="button" class="button" id="hmd-company-logo-select">Seleccionar logo</button> <button type="button" class="button" id="hmd-company-logo-clear">Quitar</button></div></div></div></section>';

 echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>02</span><div><h2>Ubicación</h2><p>Selecciona las Salas y los Displays donde se mostrará la reunión.</p></div></div><h3>Salas</h3><div class="hmd-choice-grid">';
 foreach($rooms as $x){$checked=in_array((int)$x['id'],$selectedRooms,true);echo'<label class="hmd-choice"><input class="hmd-meeting-room" type="checkbox" name="room_ids[]" value="'.(int)$x['id'].'"'.($checked?' checked':'').'><span><strong>'.esc_html($x['name']).'</strong><small>Sala</small></span></label>';}
 echo'</div><h3>Displays</h3>';

 echo'<label class="hmd-check-line"><input type="checkbox" id="hmd-auto-assign-room" name="auto_assign_room" value="1"'.checked($autoAssign,true,false).'><span>Asignar automáticamente la Sala asociada a cada Display</span></label><div class="hmd-choice-grid">';
 foreach($displays as $x){$checked=in_array((int)$x['id'],$selectedDisplays,true);echo'<label class="hmd-choice"><input class="hmd-meeting-display" data-room-id="'.(int)($x['room_id']??0).'" type="checkbox" name="display_ids[]" value="'.(int)$x['id'].'"'.($checked?' checked':'').'><span><strong>'.esc_html($x['name']).'</strong><small>'.esc_html($x['uid']).'</small></span></label>';}
 echo'</div></section></main><aside>';

 echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>03</span><div><h2>Fecha y hora</h2><p>Define el intervalo de la reunión.</p></div></div><div class="hmd-editor-stack"><div class="hmd-datetime-block"><strong>Inicio</strong><div><input type="date" required name="start_date" value="'.esc_attr($startDate).'"> ';self::timeSelect('start',$startHour,$startMinute);echo'</div></div><div class="hmd-datetime-block"><strong>Fin</strong><div><input type="date" required name="end_date" value="'.esc_attr($endDate).'"> ';self::timeSelect('end',$endHour,$endMinute);echo'</div><small>Puede finalizar otro día.</small></div></div></section>';
 echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>04</span><div><h2>Visibilidad</h2><p>Decide si la reunión aparecerá en los directorios públicos.</p></div></div><div class="hmd-editor-stack"><label class="hmd-check-line"><input type="checkbox" name="show_in_directory" value="1"'.checked(!empty($r['show_in_directory']),true,false).'><span>Mostrar en el directorio público</span></label></div></section>';
 echo'<section class="hmd-editor-card"><div class="hmd-editor-card-head"><span>05</span><div><h2>Presentación</h2><p>Elige el Template y el estado de la reunión.</p></div></div><div class="hmd-editor-stack"><label><span>Template</span><select name="template_id" required><option value="">Seleccionar Template</option>';
 foreach($templates as $x)echo'<option value="'.esc_attr($x['id']).'"'.selected((string)$r['template_id'],(string)$x['id'],false).'>'.esc_html($x['name']).'</option>';
 echo'</select></label><label><span>Estado</span><select name="status"><option value="active"'.selected($r['status'],'active',false).'>Activa</option><option value="archived"'.selected($r['status'],'archived',false).'>Archivada</option></select></label><button class="button button-primary button-hero" type="submit">Guardar reunión</button><a class="button hmd-cancel-button" href="?page=hmd-meetings">Cancelar</a></div></section>';
 $qr = null;

if ($r['id']) {
    $service = new MeetingService();
    $qr = $service->getSmartQR((int)$r['id']);
}

echo '<section class="hmd-editor-card">';
echo '<div class="hmd-editor-card-head">';
echo '<span>06</span>';
echo '<div>';
echo '<h2>Smart QR</h2>';
echo '<p>Acceso dinámico a la reunión.</p>';
echo '</div>';
echo '</div>';

echo '<div class="hmd-editor-stack">';

if($qr){

    echo '<label><span>Estado</span>';
    echo '<strong style="color:green;">Activo</strong>';
    echo '</label>';

    echo '<label><span>Token</span>';
    echo '<input readonly value="'.esc_attr($qr->token).'">';
    echo '</label>';

    $url = home_url('/smartqr/'.$qr->token);

    echo '<label><span>URL pública</span>';
    echo '<input readonly value="'.esc_attr($url).'">';
    echo '</label>';

    echo '<p>';

    echo '<a class="button" target="_blank" href="'.esc_url($url).'">Abrir</a> ';

    echo '<a class="button" href="'.
        esc_url(
            wp_nonce_url(
                admin_url(
                    'admin-post.php?action=hmd_meeting_regenerate_qr&id='.(int)$r['id']
                ),
                'hmd_meeting_regenerate_qr_'.$r['id']
            )
        ).
    '">Regenerar QR</a>';

    echo '</p>';

}else{

    echo '<p>El Smart QR se generará automáticamente al guardar esta reunión.</p>';

}

echo '<label>';
echo '<span>Privacidad</span>';

echo '<select name="privacy_level">';

echo '<option value="public">Público</option>';
echo '<option value="company">Empresa</option>';
echo '<option value="private">Privado</option>';
echo '<option value="vip">VIP</option>';

echo '</select>';

echo '</label>';

echo '</div>';

echo '</section>';
 echo'</aside></div></form>';
 echo'<script>jQuery(function($){$("#hmd-company-logo-select").on("click",function(){const f=wp.media({title:"Seleccionar logo de empresa",multiple:false,library:{type:"image"}});f.on("select",function(){const a=f.state().get("selection").first().toJSON();$("#hmd-company-logo-id").val(a.id);$("#hmd-company-logo-preview").html("<img src=\""+a.url+"\" alt=\"\">")});f.open()});$("#hmd-company-logo-clear").on("click",function(){$("#hmd-company-logo-id").val(0);$("#hmd-company-logo-preview").html("<span>Sin logo</span>")});const auto=$("#hmd-auto-assign-room"),rooms=$(".hmd-meeting-room"),displays=$(".hmd-meeting-display");function syncRooms(){if(!auto.prop("checked")){rooms.prop("disabled",false);return}const ids=new Set(displays.filter(":checked").map(function(){return String($(this).data("room-id")||0)}).get().filter(id=>id!=="0"));rooms.each(function(){$(this).prop("checked",ids.has(this.value)).prop("disabled",true)})}auto.on("change",syncRooms);displays.on("change",syncRooms);syncRooms()});</script></div>';
 }
 private static function timeSelect(string $prefix,string $hour,string $minute):void{echo'<select name="'.$prefix.'_hour" aria-label="Hora">';for($h=0;$h<24;$h++){$v=str_pad((string)$h,2,'0',STR_PAD_LEFT);echo'<option value="'.$v.'"'.selected($hour,$v,false).'>'.$v.'</option>';}echo'</select> : <select name="'.$prefix.'_minute" aria-label="Minutos">';for($m=0;$m<60;$m++){$v=str_pad((string)$m,2,'0',STR_PAD_LEFT);echo'<option value="'.$v.'"'.selected($minute,$v,false).'>'.$v.'</option>';}echo'</select>';}
 public static function save():void{if(!current_user_can('manage_options'))wp_die('No autorizado');check_admin_referer('hmd_meeting_save');$id=absint($_POST['id']??0);$name=sanitize_text_field(wp_unslash($_POST['name']??''));$roomIds=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['room_ids']??[])))));$displayIds=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['display_ids']??[])))));if(!empty($_POST['auto_assign_room'])){$roomIds=[];foreach((new \HMD\Modules\Displays\DisplayRepository())->getAll() as $display)if(in_array((int)$display['id'],$displayIds,true)&&!empty($display['room_id']))$roomIds[]=(int)$display['room_id'];$roomIds=array_values(array_unique($roomIds));}$room=(int)($roomIds[0]??0);$display=(int)($displayIds[0]??0);$start=self::composeDateTime('start');$end=self::composeDateTime('end');if($name==='')self::go('name_required');if($start===''||$end===''||$end<=$start)self::go('invalid_interval');if(!$roomIds)self::go('room_required');if(!$displayIds)self::go('display_required');foreach($roomIds as $rid){if(MeetingRepository::conflict($rid,$start,$end,$id))self::go('room_conflict');}foreach($displayIds as $did){if(MeetingRepository::displayConflict($did,$start,$end,$id))self::go('display_conflict');}$data=wp_unslash($_POST);$data['name']=$name;$data['room_id']=$room;$data['room_ids']=$roomIds;$data['display_id']=$display;$data['display_ids']=$displayIds;$data['starts_at']=$start;$data['ends_at']=$end;$meetingId = MeetingRepository::save($id,$data);

$service = new MeetingService();
$service->createSmartQR((int)$meetingId);

self::go('saved');}
 private static function composeDateTime(string $prefix):string{$date=sanitize_text_field(wp_unslash($_POST[$prefix.'_date']??''));$h=sanitize_text_field(wp_unslash($_POST[$prefix.'_hour']??''));$m=sanitize_text_field(wp_unslash($_POST[$prefix.'_minute']??''));if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||!preg_match('/^(?:[01]\d|2[0-3])$/',$h)||!preg_match('/^[0-5]\d$/',$m))return'';return$date.' '.$h.':'.$m.':00';}
 private static function go(string $n):void{wp_safe_redirect(admin_url('admin.php?page=hmd-meetings&hmd_notice='.$n));exit;}
 public static function regenerateQr(): void{if (!current_user_can('manage_options')) {wp_die('No autorizado');}$id = absint($_GET['id'] ?? 0);check_admin_referer('hmd_meeting_regenerate_qr_'.$id);$service = new MeetingService();$service->regenerateSmartQR($id);wp_safe_redirect(admin_url('admin.php?page=hmd-meetings&action=edit&id='.$id.'&hmd_notice=saved'));exit;}
 public static function delete():void{if(!current_user_can('manage_options'))wp_die('No autorizado');$id=absint($_GET['id']??0);check_admin_referer('hmd_meeting_delete_'.$id);MeetingRepository::delete($id);wp_safe_redirect(admin_url('admin.php?page=hmd-meetings'));exit;}
}
