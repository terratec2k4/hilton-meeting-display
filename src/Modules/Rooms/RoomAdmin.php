<?php
namespace HMD\Modules\Rooms;

defined('ABSPATH') || exit;

final class RoomAdmin
{
    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function assets(string $hook): void
    {
        if (strpos($hook, 'hmd-rooms') === false && (($_GET['page'] ?? '') !== 'hmd-rooms')) return;
        wp_enqueue_style('hmd-admin-ui', plugins_url('src/Admin/admin-ui.css', HMD_PLUGIN_FILE), [], HMD_VERSION);
    }

    public static function menu(): void
    {
        add_submenu_page(
            'hmd-dashboard',
            'Rooms',
            'Rooms',
            'manage_options',
            'hmd-rooms',
            [self::class, 'render']
        );
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $repo = new RoomRepository();
        $service = new RoomService();

        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';

        if ($action === 'delete' && isset($_GET['id'])) {
            $id = absint($_GET['id']);
            check_admin_referer('hmd_delete_room_' . $id);
            $repo->delete($id);
            self::notice('Sala eliminada correctamente.');
            $action = '';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('hmd_save_room');

            $data = $service->validate($_POST);

            if ($action === 'edit' && isset($_GET['id'])) {
                $roomId=absint($_GET['id']);$repo->update($roomId, $data);$repo->saveLevel($roomId,(string)($_POST['level']??''));
                self::notice('Sala actualizada correctamente.');
            } else {
                $roomId=$repo->create($data);$repo->saveLevel($roomId,(string)($_POST['level']??''));
                self::notice('Sala creada correctamente.');
            }

            $action = '';
        }

        if ($action === 'new' || $action === 'edit') {
            self::form($repo, $action);
            return;
        }

        self::list($repo);
    }

    private static function list(RoomRepository $repo): void
    {
        $rooms = $repo->getAll();
        $displayRepo = class_exists('\\HMD\\Modules\\Displays\\DisplayRepository') ? new \HMD\Modules\Displays\DisplayRepository() : null;
        $displays = $displayRepo ? $displayRepo->getAll() : [];
        $counts = [];
        foreach ($displays as $display) {
            $rid = (int)($display['room_id'] ?? 0);
            if ($rid) $counts[$rid] = ($counts[$rid] ?? 0) + 1;
        }

        echo '<div class="wrap hmd-admin-ui hmd-rooms-ui">';
        echo '<div class="hmd-ui-header"><div><span class="hmd-ui-eyebrow">HMDisplay · Espacios</span><h1>Rooms</h1><p>Salas físicas disponibles para reuniones y Displays.</p></div><div class="hmd-ui-actions"><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=hmd-rooms&action=new')).'">+ Nueva sala</a></div></div>';

        if (!$rooms) {
            echo '<div class="hmd-room-empty"><h2>Crea tu primera sala</h2><p>Las salas permiten relacionar reuniones con los Displays físicos del hotel.</p><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=hmd-rooms&action=new')).'">Crear sala</a></div></div>';
            return;
        }

        echo '<div class="hmd-room-grid">';
        foreach ($rooms as $room) {
            $id = (int)$room['id'];
            $active = (($room['status'] ?? 'active') === 'active');
            $delete = wp_nonce_url(admin_url('admin.php?page=hmd-rooms&action=delete&id='.$id), 'hmd_delete_room_'.$id);
            echo '<article class="hmd-room-card">';
            echo '<div class="hmd-room-card-head"><span class="hmd-room-icon">ROOM</span><span class="hmd-room-status '.($active?'is-active':'is-inactive').'">'.($active?'Activa':'Inactiva').'</span></div>';
            echo '<div class="hmd-room-card-body"><span class="hmd-ui-eyebrow">SALA</span><h2>'.esc_html($room['name']).'</h2><p>'.esc_html(($room['location'] ?? '') ?: 'Localización no indicada').'</p>';
            echo '<div class="hmd-room-stats"><div><strong>'.(int)($counts[$id] ?? 0).'</strong><span>Displays asociados</span></div><div><strong>#'.$id.'</strong><span>ID interno</span></div></div></div>';
            echo '<div class="hmd-room-card-actions"><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=hmd-rooms&action=edit&id='.$id)).'">Configurar</a><a class="button-link-delete" onclick="return confirm(\'¿Eliminar esta sala? Comprueba antes que no tenga Displays o reuniones asociados.\');" href="'.esc_url($delete).'">Eliminar</a></div>';
            echo '</article>';
        }
        echo '</div></div>';
    }

    private static function form(RoomRepository $repo, string $action): void
    {
        $room = ['name'=>'','location'=>'','level'=>'','status'=>'active'];
        if ($action === 'edit' && isset($_GET['id'])) $room = $repo->getById(absint($_GET['id'])) ?: $room;
        $isEdit = $action === 'edit';

        echo '<div class="wrap hmd-admin-ui hmd-rooms-ui">';
        echo '<div class="hmd-ui-header"><div><span class="hmd-ui-eyebrow">HMDisplay · Rooms</span><h1>'.($isEdit?'Configurar sala':'Nueva sala').'</h1><p>'.($isEdit?'Identidad, ubicación y disponibilidad del espacio.':'Añade un nuevo espacio físico para reuniones y señalización.').'</p></div><div class="hmd-ui-actions"><a class="button" href="'.esc_url(admin_url('admin.php?page=hmd-rooms')).'">← Rooms</a></div></div>';

        echo '<form method="post" class="hmd-room-editor">';
        wp_nonce_field('hmd_save_room');

        echo '<main>';
        echo '<section class="hmd-room-section"><div class="hmd-room-section-head"><span>01</span><div><h2>Identidad de la sala</h2><p>Información utilizada en reuniones, directorios y Displays.</p></div></div>';
        echo '<div class="hmd-room-fields"><label class="is-wide"><span>Nombre de la sala</span><input name="name" required value="'.esc_attr($room['name']).'" placeholder="Ej. Priorat"></label><label><span>Level</span><input name="level" value="'.esc_attr($room['level']??'').'" placeholder="Ej. Level 1"><small>Agrupación operativa usada por Smart Totems.</small></label><label><span>Localización descriptiva</span><input name="location" value="'.esc_attr($room['location']).'" placeholder="Ej. Zona Meetings"><small>Descripción opcional de la ubicación física.</small></label></div></section>';

        echo '<section class="hmd-room-section"><div class="hmd-room-section-head"><span>02</span><div><h2>Disponibilidad</h2><p>Controla si la sala puede utilizarse operativamente.</p></div></div>';
        echo '<div class="hmd-room-status-picker"><label><input type="radio" name="status" value="active" '.checked($room['status'] ?? 'active','active',false).'><span><strong>Activa</strong><small>Disponible para la operación habitual.</small></span></label><label><input type="radio" name="status" value="inactive" '.checked($room['status'] ?? 'active','inactive',false).'><span><strong>Inactiva</strong><small>Mantiene la sala registrada pero fuera de operación.</small></span></label></div></section>';
        echo '</main>';

        echo '<aside><section class="hmd-room-section hmd-room-summary"><span class="hmd-ui-eyebrow">RESUMEN</span><div class="hmd-room-summary-icon">ROOM</div><h2 id="hmd-room-summary-name">'.esc_html($room['name'] ?: 'Nueva sala').'</h2><p id="hmd-room-summary-location">'.esc_html($room['location'] ?: 'Localización pendiente').'</p><button class="button button-primary button-hero" type="submit">'.($isEdit?'Guardar cambios':'Crear sala').'</button></section></aside>';
        echo '</form></div>';
        echo '<script>document.addEventListener("DOMContentLoaded",function(){const n=document.querySelector(\'input[name="name"]\'),l=document.querySelector(\'input[name="location"]\'),sn=document.getElementById("hmd-room-summary-name"),sl=document.getElementById("hmd-room-summary-location");function sync(){sn.textContent=n.value||"Nueva sala";sl.textContent=l.value||"Localización pendiente"}n.addEventListener("input",sync);l.addEventListener("input",sync);sync()});</script>';
    }

    private static function notice(string $message): void
    {
        echo '<div class="notice notice-success"><p>' . esc_html($message) . '</p></div>';
    }
}
