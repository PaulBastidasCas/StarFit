<?php

namespace App\DTOs\Fidelizacion;

final readonly class AplicarCambioFechaNacimientoDTO
{
    public function __construct(
        public int $solicitudId,
        public int $usuarioId,
        public ?string $metodoPago = null,
        public ?string $referencia = null,
    ) {}
}