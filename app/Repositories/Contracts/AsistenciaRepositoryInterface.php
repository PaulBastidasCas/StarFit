<?php

namespace App\Repositories\Contracts;

use App\DTOs\Asistencia\RegistrarEntradaDTO;
use App\DTOs\Asistencia\RegistrarSalidaDTO;
use Illuminate\Support\Collection;

interface AsistenciaRepositoryInterface
{
    public function aforoActual(): Collection;
    public function asistenciaHoy(): Collection;
    public function resumenDiario(?string $desde = null, ?string $hasta = null): Collection;
    public function registrarEntrada(RegistrarEntradaDTO $dto): int;
    public function registrarSalida(RegistrarSalidaDTO $dto): void;
    public function cerrarPendientes(): int;
}