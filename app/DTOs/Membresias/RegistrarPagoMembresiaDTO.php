<?php

namespace App\DTOs\Membresias;

final readonly class RegistrarPagoMembresiaDTO
{
    public function __construct(
        public int $membresiaId,
        public int $usuarioId,
        public float $monto,
        public string $metodoPago,
        public ?string $referencia = null,
        public string $concepto = 'Abono',
    ) {}
}