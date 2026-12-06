<?php

namespace App\DTOs\Caja;

final readonly class AbrirTurnoDTO
{
    public function __construct(
        public int $usuarioId,
        public float $fondoInicial = 0.0,
    ) {}
}