<?php
namespace HMD\Modules\Templates;

defined('ABSPATH') || exit;

final class TemplateForm {

    public static function render(): void {
        echo '<div class="wrap"><h1>Nuevo Template</h1>';
        echo '<form method="post">';
        echo '<input type="text" name="template_name" placeholder="Nombre" />';
        echo '<br><br><button class="button button-primary">Guardar</button>';
        echo '</form></div>';
    }
}
