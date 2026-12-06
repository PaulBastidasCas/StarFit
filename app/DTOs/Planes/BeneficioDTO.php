<?php

namespace App\DTOs\Planes;

final readonly class BeneficioDTO
{
    public function __construct(
        public int $adminId,
        public string $nombre,
        public ?string $descripcion = null,
        public bool $esZonaHumeda = false,
    ) {}
}