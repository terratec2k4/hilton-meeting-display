<?php
namespace HMD\Modules\Rooms;

defined('ABSPATH') || exit;

final class RoomTable
{
    public static function render(array $rooms): void
    {
        echo '<table class="widefat"><thead><tr>';
        echo '<th>Nombre</th><th>Localización</th><th>Estado</th><th>Acciones</th>';
        echo '</tr></thead><tbody>';

        foreach ($rooms as $room) {
            echo '<tr>';
            echo '<td>'.esc_html($room['name']).'</td>';
            echo '<td>'.esc_html($room['location']).'</td>';
            echo '<td>'.esc_html($room['status']).'</td>';
            echo '<td>Editar | Borrar</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }
}
