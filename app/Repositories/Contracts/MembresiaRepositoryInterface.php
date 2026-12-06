<?php

namespace App\Repositories\Contracts;

use App\DTOs\Membresias\AsignarMembresiaDTO;
use App\DTOs\Membresias\CancelarMembresiaDTO;
use App\DTOs\Membresias\MejorarMembresiaDTO;
use App\DTOs\Membresias\RegistrarPagoMembresiaDTO;
use Illuminate\Support\Collection;

interface MembresiaRepositoryInterface
{
    public function listarPorCliente(int $clienteId): Collection;
    public function listarTodas(?string $semaforo = null, ?string $estado = null): Collection;
    public function asignar(AsignarMembresiaDTO $dto): int;
    public function registrarPago(RegistrarPagoMembresiaDTO $dto): int;
    public function cotizarMejora(int $membresiaId, int $planNuevoId): object;
    public function mejorar(MejorarMembresiaDTO $dto): int;
    public function cancelar(CancelarMembresiaDTO $dto): void;
    public function historialPagos(?int $clienteId = null, ?string $desde = null, ?string $hasta = null): Collection;
    public function actualizarVencidas(): int;
}