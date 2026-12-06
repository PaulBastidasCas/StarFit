<?php

namespace App\DTOs\Fidelizacion;

final readonly class RutinaDTO
{
    /**
     * @param array<int, array{
     *     dia_semana: int,
     *     orden: int,
     *     ejercicio: string,
     *     series: int,
     *     repeticiones: int
     * }> $detalles
     */
    public function __construct(
        public int $clienteId,
        public int $usuarioId,
        public string $nombre,
        public ?string $objetivo,
        public string $semanaInicio,
        public int $duracionSemanas,
        public array $detalles = [],
    ) {}
}