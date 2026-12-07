<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Transaccion;
use Illuminate\Support\Facades\DB;

final class MembresiaService
{
    public function asignar(
        int $clienteId,
        int $planId,
        int $usuarioId,
        string $montoPagado,
        string $metodoPago,
        ?string $referencia = null,
        ?string $observacion = null
    ): int {
        return Transaccion::run($usuarioId, static function () use (
            $clienteId,
            $planId,
            $usuarioId,
            $montoPagado,
            $metodoPago,
            $referencia,
            $observacion
        ): int {
            // El 7.º parámetro de la función es el CONCEPTO del pago; con NULL la base pone
            // «Nueva membresía» o «Renovación». La observación no tiene columna propia.
            $row = DB::selectOne(
                'SELECT starfit.fn_asignar_membresia(?, ?, ?, ?, ?::numeric, ?) AS id',
                [$clienteId, $planId, $usuarioId, $metodoPago, $montoPagado, $referencia]
            );

            return (int) $row->id;
        });
    }

    public function registrarPago(
        int $membresiaId,
        int $usuarioId,
        string $monto,
        string $metodoPago,
        ?string $referencia = null,
        ?string $observacion = null
    ): int {
        return Transaccion::run($usuarioId, static function () use (
            $membresiaId,
            $usuarioId,
            $monto,
            $metodoPago,
            $referencia,
            $observacion
        ): int {
            // El 6.º parámetro es el CONCEPTO (por defecto «Abono»); pasar NULL viola NOT NULL.
            $row = DB::selectOne(
                'SELECT starfit.fn_registrar_pago(?, ?, ?::numeric, ?, ?) AS id',
                [$membresiaId, $usuarioId, $monto, $metodoPago, $referencia]
            );

            return (int) $row->id;
        });
    }

    public function cotizarMejora(int $membresiaId, int $planNuevoId): object
    {
        return DB::selectOne(
            'SELECT * FROM starfit.fn_cotizar_mejora(?, ?)',
            [$membresiaId, $planNuevoId]
        );
    }

    public function mejorar(
        int $membresiaId,
        int $planNuevoId,
        int $usuarioId,
        ?string $montoPagado = null,
        string $metodoPago = 'efectivo',
        ?string $referencia = null,
        ?string $observacion = null
    ): int {
        return Transaccion::run($usuarioId, static function () use (
            $membresiaId,
            $planNuevoId,
            $usuarioId,
            $metodoPago,
            $referencia
        ): int {
            $row = DB::selectOne(
                'SELECT starfit.fn_mejorar_membresia(?, ?, ?, ?, ?) AS id',
                [$membresiaId, $planNuevoId, $usuarioId, $metodoPago, $referencia]
            );

            return (int) $row->id;
        });
    }

    public function cancelar(int $membresiaId, int $adminId, string $motivo): void
    {
        Transaccion::run($adminId, static function () use ($membresiaId, $adminId, $motivo): void {
            DB::statement(
                'SELECT starfit.fn_cancelar_membresia(?, ?, ?)',
                [$membresiaId, $adminId, $motivo]
            );
        });
    }

    public function actualizarVencidas(): int
    {
        return Transaccion::run(null, static function (): int {
            $row = DB::selectOne('SELECT starfit.fn_actualizar_membresias_vencidas() AS total');

            return (int) $row->total;
        });
    }
}