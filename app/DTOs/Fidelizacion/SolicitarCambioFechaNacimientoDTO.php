<?php

namespace App\DTOs\Fidelizacion;

final readonly class SolicitarCambioFechaNacimientoDTO
{
    public function __construct(
        public int $clienteId,
        public int $usuarioId,
        public string $fechaNueva,
        public string $motivo,
    ) {}
}