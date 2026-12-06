<?php

namespace App\DTOs\Caja;

final readonly class RevisarTurnoDTO
{
    public function __construct(
        public int $turnoId,
        public int $adminId,
        public ?string $observacion = null,
    ) {}
}