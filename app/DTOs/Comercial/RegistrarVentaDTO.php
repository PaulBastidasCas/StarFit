<?php

namespace App\DTOs\Comercial;

final readonly class RegistrarVentaDTO
{
    /** @param array<int, array{producto_id: int, cantidad: int}> $items */
    public function __construct(
        public int $usuarioId,
        public string $metodoPago,
        public array $items,
        public ?int $clienteId = null,
        public ?string $referencia = null,
    ) {}
}