<?php

namespace App\Repositories\Contracts;

use App\DTOs\Caja\AbrirTurnoDTO;
use App\DTOs\Caja\CerrarTurnoDTO;
use App\DTOs\Caja\RevisarTurnoDTO;
use Illuminate\Support\Collection;

interface CajaRepositoryInterface
{
    public function turnoAbierto(): ?object;
    public function listarTurnos(?string $estado = null, int $limite = 30): Collection;
    public function resumenTurno(int $turnoId): object;
    public function abrirTurno(AbrirTurnoDTO $dto): int;
    public function cerrarTurno(CerrarTurnoDTO $dto): float;
    public function revisarTurno(RevisarTurnoDTO $dto): void;
    public function movimientosDelDia(?string $fecha = null): Collection;
    public function cierreDiario(?string $fecha = null): object;
    public function historicoCierres(int $limite = 30): Collection;
}