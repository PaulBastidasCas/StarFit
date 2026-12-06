<?php

namespace App\DTOs\Planes;

final readonly class PlanDTO
{
    /** @param array<int, array{beneficio_id: int, detalle: ?string}> $beneficios */
    public function __construct(
        public int $adminId,
        public string $nombre,
        public int $duracionDias,
        public float $precio,
        public ?string $descripcion = null,
        public bool $activo = true,
        public array $beneficios = [],
    ) {}
}