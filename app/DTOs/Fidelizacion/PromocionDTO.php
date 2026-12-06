<?php

namespace App\DTOs\Fidelizacion;

final readonly class PromocionDTO
{
    public function __construct(
        public int $adminId,
        public ?int $planId,
        public string $titulo,
        public ?string $descripcion,
        public ?string $condiciones,
        public string $fechaInicio,
        public string $fechaFin,
        public ?float $descuentoPct = null,
        public bool $activa = true,
    ) {}
}