<?php

namespace App\DTOs\Membresias;

final readonly class MejorarMembresiaDTO
{
    public function __construct(
        public int $membresiaId,
        public int $planNuevoId,
        public int $usuarioId,
        public string $metodoPago,
        public ?string $referencia = null,
    ) {}
}