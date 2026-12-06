<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Transaccion;
use Illuminate\Support\Facades\DB;

final class TurnoCajaService
{
    public function abrir(int $usuarioId, string $fondoInicial = '0.00'): int
    {
        return Transaccion::run($usuarioId, static function () use ($usuarioId, $fondoInicial): int {
            $row = DB::selectOne(
                'SELECT starfit.fn_abrir_turno(?, ?::numeric) AS id',
                [$usuarioId, $fondoInicial]
            );

            return (int) $row->id;
        });
    }

    public function resumen(int $turnoId): object
    {
        return DB::selectOne(
            'SELECT * FROM starfit.fn_resumen_turno(?)',
            [$turnoId]
        );
    }

    public function cerrar(
        int $turnoId,
        int $usuarioId,
        string $efectivoContado,
        ?string $observacion = null
    ): object {
        return Transaccion::run($usuarioId, static function () use (
            $turnoId,
            $usuarioId,
            $efectivoContado,
            $observacion
        ): object {
            return DB::selectOne(
                'SELECT * FROM starfit.fn_cerrar_turno(?, ?, ?::numeric, ?)',
                [$turnoId, $usuarioId, $efectivoContado, $observacion]
            );
        });
    }

    public function revisar(int $turnoId, int $adminId, ?string $observacion = null): void
    {
        Transaccion::run($adminId, static function () use ($turnoId, $adminId, $observacion): void {
            DB::statement(
                'SELECT starfit.fn_revisar_turno(?, ?, ?)',
                [$turnoId, $adminId, $observacion]
            );
        });
    }
}