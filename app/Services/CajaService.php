<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class CajaService
{
    /**
     * @return array{fecha: string, totales: object, movimientos: array<int, object>}
     */
    public function resumenDiario(?string $fecha = null): array
    {
        $fechaCorte = $fecha ?? now('America/Guayaquil')->toDateString();

        $totales = DB::selectOne(
            'SELECT * FROM starfit.fn_cierre_caja(?::date)',
            [$fechaCorte]
        );

        $movimientos = DB::select(
            'SELECT * FROM starfit.vw_movimientos_caja WHERE fecha = ?::date ORDER BY fecha_hora ASC, id_origen ASC',
            [$fechaCorte]
        );

        return [
            'fecha'       => $fechaCorte,
            'totales'     => $totales,
            'movimientos' => $movimientos,
        ];
    }
}