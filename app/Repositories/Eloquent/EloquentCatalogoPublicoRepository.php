<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\CatalogoPublicoRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentCatalogoPublicoRepository implements CatalogoPublicoRepositoryInterface
{
    public function planesActivosConBeneficios(): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.vw_planes_publicos ORDER BY precio ASC'))
            ->map(function (object $plan) {
                $plan->beneficios = json_decode($plan->beneficios ?? '[]', true);
                return $plan;
            });
    }

    public function promocionesVigentes(): Collection
    {
        return collect(DB::select('SELECT * FROM starfit.vw_promociones_vigentes ORDER BY fecha_fin ASC'));
    }

    public function diaZonasHumedas(): int
    {
        $row = DB::selectOne("SELECT valor FROM starfit.parametros WHERE clave = 'dia_zonas_humedas'");
        return (int) ($row->valor ?? 3);
    }
}