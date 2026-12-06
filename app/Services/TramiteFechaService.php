<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Transaccion;
use Illuminate\Support\Facades\DB;

final class TramiteFechaService
{
    public function verificar(int $clienteId, int $usuarioId): void
    {
        Transaccion::run($usuarioId, static function () use ($clienteId, $usuarioId): void {
            DB::statement(
                'SELECT starfit.fn_verificar_fecha_nacimiento(?, ?)',
                [$clienteId, $usuarioId]
            );
        });
    }

    public function solicitar(int $clienteId, int $usuarioId, string $fechaNueva, string $motivo): int
    {
        return Transaccion::run($usuarioId, static function () use (
            $clienteId,
            $usuarioId,
            $fechaNueva,
            $motivo
        ): int {
            $row = DB::selectOne(
                'SELECT starfit.fn_solicitar_cambio_fecha_nacimiento(?, ?, ?::date, ?) AS id',
                [$clienteId, $usuarioId, $fechaNueva, $motivo]
            );

            return (int) $row->id;
        });
    }

    public function revisar(
        int $solicitudId,
        int $adminId,
        bool $aprobar,
        ?string $observacion = null,
        bool $exonerar = false
    ): void {
        Transaccion::run($adminId, static function () use (
            $solicitudId,
            $adminId,
            $aprobar,
            $observacion,
            $exonerar
        ): void {
            DB::statement(
                'SELECT starfit.fn_revisar_cambio_fecha_nacimiento(?, ?, ?::boolean, ?, ?::boolean)',
                [
                    $solicitudId,
                    $adminId,
                    $aprobar ? 'true' : 'false',
                    $observacion,
                    $exonerar ? 'true' : 'false',
                ]
            );
        });
    }

    public function aplicar(
        int $solicitudId,
        int $usuarioId,
        ?string $metodoPago = null,
        ?string $referencia = null
    ): void {
        Transaccion::run($usuarioId, static function () use (
            $solicitudId,
            $usuarioId,
            $metodoPago,
            $referencia
        ): void {
            DB::statement(
                'SELECT starfit.fn_aplicar_cambio_fecha_nacimiento(?, ?, ?, ?)',
                [$solicitudId, $usuarioId, $metodoPago, $referencia]
            );
        });
    }
}