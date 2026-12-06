<?php

namespace App\DTOs\Asistencia;

final readonly class RegistrarEntradaDTO
{
    public function __construct(
        public int $clienteId,
        public int $usuarioId,
        public string $area = 'general',
    ) {}
}