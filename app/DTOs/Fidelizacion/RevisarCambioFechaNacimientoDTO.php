<?php

namespace App\DTOs\Fidelizacion;

final readonly class RevisarCambioFechaNacimientoDTO
{
    public function __construct(
        public int $solicitudId,
        public int $adminId,
        public bool $aprobar,
        public ?string $observacion = null,
        public bool $exonerar = false,
    ) {}
}