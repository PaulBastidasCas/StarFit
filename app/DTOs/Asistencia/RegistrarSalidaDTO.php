<?php

namespace App\DTOs\Asistencia;

final readonly class RegistrarSalidaDTO
{
    public function __construct(
        public int $asistenciaId,
        public int $usuarioId,
    ) {}
}