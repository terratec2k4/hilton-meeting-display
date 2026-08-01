<?php
namespace HMD\Modules\Templates\Designer\Components;

final class Clock implements Component {
    public function render(): string {
        return 'Hora';
    }
}
