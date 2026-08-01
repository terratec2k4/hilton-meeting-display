<?php
namespace HMD\Modules\Templates\Designer;

defined('ABSPATH') || exit;

final class DesignerRenderer {

    public static function render(int $template_id): string {

        $layout = LayoutLoader::load($template_id);

        $html = '<div class="hmd-canvas" style="width:960px;height:540px;border:1px solid #ccc;position:relative;background:#fff;">';

        $html .= Renderer::render($layout);

        $html .= '</div>';

        return $html;
    }
}
