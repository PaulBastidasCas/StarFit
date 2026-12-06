<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Transaccion;
use Illuminate\Support\Facades\DB;

final class AsistenciaService
{
    public function registrarEntrada(int $clienteId, int $usuarioId, string $area = 'general'): int
    {
        return Transaccion::run($usuarioId, static function () use ($clienteId, $usuarioId, $area): int {
            $row = DB::selectOne(
                'SELECT starfit.fn_registrar_entrada(?, ?, ?) AS id',
                [$clienteId, $usuarioId, $area]
            );

            return (int) $row->id;
        });
    }

    public function registrarSalida(int $asistenciaId, int $usuarioId): void
    {
        Transaccion::run($usuarioId, static function () use ($asistenciaId, $usuarioId): void {
            DB::statement(
                'SELECT starfit.fn_registrar_salida(?, ?)',
                [$asistenciaId, $usuarioId]
            );
        });
    }

    /**
     * @return array<int, object>
     */
    public function aforoActual(): array
    {
        return DB::select('SELECT * FROM starfit.fn_aforo_actual()');
    }

    public function cerrarPendientes(): int
    {
        return Transaccion::run(null, static function (): int {
            $row = DB::selectOne('SELECT starfit.fn_cerrar_asistencias_pendientes() AS total');

            return (int) $row->total;
        });
    }
}