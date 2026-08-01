<?php
namespace HMD\Modules\Templates\Designer\Components;

final class Text implements Component {

    public function data(): array {
        return [
            'type' => 'text',
            'x' => 100,
            'y' => 100,
            'properties' => [
                'text' => 'Nuevo texto'
            ]
        ];
    }
}
