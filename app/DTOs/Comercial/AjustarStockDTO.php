<?php

namespace App\DTOs\Comercial;

final readonly class AjustarStockDTO
{
    public function __construct(
        public int $productoId,
        public int $cantidad,
        public int $usuarioId,
        public string $motivo,
    ) {}
}