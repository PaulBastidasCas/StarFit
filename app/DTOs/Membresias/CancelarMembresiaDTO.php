<?php

namespace App\DTOs\Membresias;

final readonly class CancelarMembresiaDTO
{
    public function __construct(
        public int $membresiaId,
        public int $adminId,
        public string $motivo,
    ) {}
}