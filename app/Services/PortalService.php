<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class PortalService
{
    public function miMembresia(int $usuarioId): ?object
    {
        return DB::selectOne(
            'SELECT * FROM starfit.fn_portal_mi_membresia(?)',
            [$usuarioId]
        );
    }

    /**
     * @return array<int, object>
     */
    public function historialPagos(int $usuarioId): array
    {
        return DB::select(
            'SELECT * FROM starfit.fn_portal_historial_pagos(?)',
            [$usuarioId]
        );
    }

    /**
     * @return array<int, object>
     */
    public function misCompras(int $usuarioId): array
    {
        return DB::select(
            'SELECT * FROM starfit.fn_portal_mis_compras(?)',
            [$usuarioId]
        );
    }

    /**
     * @return array<int, object>
     */
    public function miRutina(int $usuarioId): array
    {
        return DB::select(
            'SELECT * FROM starfit.fn_portal_mi_rutina(?)',
            [$usuarioId]
        );
    }

    /**
     * @return array<int, object>
     */
    public function misAsistencias(int $usuarioId, int $limite = 30): array
    {
        return DB::select(
            'SELECT * FROM starfit.fn_portal_mis_asistencias(?, ?)',
            [$usuarioId, $limite]
        );
    }
}