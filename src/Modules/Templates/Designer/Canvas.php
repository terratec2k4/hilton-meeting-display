<?php
namespace HMD\Modules\Templates\Designer;

defined('ABSPATH') || exit;

final class Canvas {

    public static function render(): string {
        return '
        <div class="hmd-designer-layout">
            <div class="hmd-canvas" id="hmd-canvas" data-width="1920" data-height="1080"></div>
            <div class="hmd-components">
                <h3>Componentes</h3>
                <button class="button" id="hmd-add-text">+ Texto</button>
                <button class="button">+ Imagen</button>
                <button class="button">+ Logo</button>
                <button class="button">+ Hora</button>
                <button class="button">+ Fecha</button>
            </div>
        </div>';
    }
}
