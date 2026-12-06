<?php

namespace App\DTOs\Comercial;

final readonly class ProductoDTO
{
    public function __construct(
        public int $usuarioId,
        public string $nombre,
        public float $precio,
        public int $stockInicial = 0,
        public int $stockMinimo = 0,
        public bool $activo = true,
    ) {}
}