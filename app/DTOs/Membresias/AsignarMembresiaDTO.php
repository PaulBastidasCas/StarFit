<?php

namespace App\DTOs\Membresias;

final readonly class AsignarMembresiaDTO
{
    public function __construct(
        public int $clienteId,
        public int $planId,
        public int $usuarioId,
        public string $metodoPago,
        public ?float $monto = null,
        public ?string $referencia = null,
        public ?string $concepto = null,
    ) {}
}