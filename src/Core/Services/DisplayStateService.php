<?php
declare(strict_types=1);

namespace HMD\Core\Services;

use HMD\Core\DTO\DisplayState;

/**
 * DisplayStateService
 * BUILD-0.9.5.6
 *
 * Primera implementación. Actualmente crea el DTO.
 * En siguientes tickets integrará los repositorios reales
 * y la caché de estado.
 */
final class DisplayStateService
{
    public function create(
        string $uid,
        ?int $meetingId,
        ?int $templateId,
        int $version = 1,
        ?string $updatedAt = null,
        bool $refresh = true
    ): DisplayState {

        return new DisplayState(
            uid: $uid,
            meetingId: $meetingId,
            templateId: $templateId,
            version: $version,
            updatedAt: $updatedAt,
            refresh: $refresh
        );
    }
}
