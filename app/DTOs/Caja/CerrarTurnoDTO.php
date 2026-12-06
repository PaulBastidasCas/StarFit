<?php

namespace App\DTOs\Caja;

final readonly class CerrarTurnoDTO
{
    public function __construct(
        public int $turnoId,
        public int $usuarioId,
        public float $efectivoContado,
        public ?string $observacion = null,
    ) {}
}