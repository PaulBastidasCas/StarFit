<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\PortalClienteRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentPortalClienteRepository implements PortalClienteRepositoryInterface
{
    public function miMembresia(int $usuarioId): ?object
    {
        $row = DB::selectOne('SELECT * FROM starfit.fn_portal_mi_membresia(?)', [$usuarioId]);
        if ($row !== null) {
            $row->beneficios = json_decode($row->beneficios ?? '[]', true);
        }

        return $row;
    }

    public function misPagos(int $usuarioId): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.fn_portal_mis_pagos(?)', [$usuarioId]));
    }

    public function miRutina(int $usuarioId): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.fn_portal_mi_rutina(?)', [$usuarioId]));
    }

    public function misCompras(int $usuarioId): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.fn_portal_mis_compras(?)', [$usuarioId]))
            ->map(function (object $compra) {
                $compra->productos = json_decode($compra->productos ?? '[]', true);
                return $compra;
            });
    }

    public function misAsistencias(int $usuarioId): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.fn_portal_mis_asistencias(?)', [$usuarioId]));
    }
}