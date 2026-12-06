<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Membresias\AsignarMembresiaDTO;
use App\DTOs\Membresias\CancelarMembresiaDTO;
use App\DTOs\Membresias\MejorarMembresiaDTO;
use App\DTOs\Membresias\RegistrarPagoMembresiaDTO;
use App\Repositories\Contracts\MembresiaRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentMembresiaRepository implements MembresiaRepositoryInterface
{
    public function listarPorCliente(int $clienteId): Collection
    {
        return collect(DB::select(
            'SELECT * FROM starfit.vw_membresias WHERE cliente_id = ? ORDER BY fecha_fin DESC, membresia_id DESC',
            [$clienteId]
        ));
    }

    public function listarTodas(?string $semaforo = null, ?string $estado = null): Collection
    {
        $sql = 'SELECT * FROM starfit.vw_membresias WHERE 1 = 1';
        $params = [];

        if ($semaforo !== null) {
            $sql .= ' AND semaforo = ?';
            $params[] = $semaforo;
        }
        if ($estado !== null) {
            $sql .= ' AND estado = ?';
            $params[] = $estado;
        }
        $sql .= ' ORDER BY fecha_fin DESC, membresia_id DESC';

        return collect(DB::select($sql, $params));
    }

    public function asignar(AsignarMembresiaDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_asignar_membresia(?, ?, ?, ?, ?, ?, ?) AS id',
                [
                    $dto->clienteId,
                    $dto->planId,
                    $dto->usuarioId,
                    $dto->metodoPago,
                    $dto->monto,
                    $dto->referencia,
                    $dto->concepto,
                ]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function registrarPago(RegistrarPagoMembresiaDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_registrar_pago(?, ?, ?, ?, ?, ?) AS id',
                [
                    $dto->membresiaId,
                    $dto->usuarioId,
                    $dto->monto,
                    $dto->metodoPago,
                    $dto->referencia,
                    $dto->concepto,
                ]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function cotizarMejora(int $membresiaId, int $planNuevoId): object
    {
        return DB::selectOne(
            'SELECT * FROM starfit.fn_cotizar_mejora(?, ?)',
            [$membresiaId, $planNuevoId]
        );
    }

    public function mejorar(MejorarMembresiaDTO $dto): int
    {
        return Transaccion::ejecutar(function () use ($dto) {
            $row = DB::selectOne(
                'SELECT starfit.fn_mejorar_membresia(?, ?, ?, ?, ?) AS id',
                [
                    $dto->membresiaId,
                    $dto->planNuevoId,
                    $dto->usuarioId,
                    $dto->metodoPago,
                    $dto->referencia,
                ]
            );

            return (int) $row->id;
        }, $dto->usuarioId);
    }

    public function cancelar(CancelarMembresiaDTO $dto): void
    {
        Transaccion::ejecutar(
            fn () => DB::statement(
                'SELECT starfit.fn_cancelar_membresia(?, ?, ?)',
                [$dto->membresiaId, $dto->adminId, $dto->motivo]
            ),
            $dto->adminId
        );
    }

    public function historialPagos(?int $clienteId = null, ?string $desde = null, ?string $hasta = null): Collection
    {
        $sql = 'SELECT * FROM starfit.vw_historial_pagos WHERE 1 = 1';
        $params = [];

        if ($clienteId !== null) {
            $sql .= ' AND cliente_id = ?';
            $params[] = $clienteId;
        }
        if ($desde !== null) {
            $sql .= ' AND fecha >= ?::date';
            $params[] = $desde;
        }
        if ($hasta !== null) {
            $sql .= ' AND fecha <= ?::date';
            $params[] = $hasta;
        }
        $sql .= ' ORDER BY fecha_pago DESC';

        return collect(DB::select($sql, $params));
    }

    public function actualizarVencidas(): int
    {
        $row = DB::selectOne('SELECT starfit.fn_actualizar_membresias_vencidas() AS total');
        return (int) $row->total;
    }
}