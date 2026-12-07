<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicoController extends Controller
{
    public function inicio(): View
    {
        $planes = DB::table('vw_planes_publicos')
            ->orderBy('duracion_dias')
            ->get()
            ->map(function (object $plan): object {
                $plan->beneficios = json_decode($plan->beneficios ?? '[]', true);
                return $plan;
            });

        $promociones = DB::table('vw_promociones_vigentes')
            ->orderBy('fecha_fin')
            ->limit(3)
            ->get();

        return view('publico.inicio', compact('planes', 'promociones'));
    }

    public function servicios(): View
    {
        $planes = DB::table('vw_planes_publicos')
            ->orderBy('duracion_dias')
            ->get()
            ->map(function (object $plan): object {
                $plan->beneficios = json_decode($plan->beneficios ?? '[]', true);
                return $plan;
            });

        $diaZonasHumedas = (int) (DB::table('parametros')
            ->where('clave', 'dia_zonas_humedas')
            ->value('valor') ?? 3);

        return view('publico.servicios', compact('planes', 'diaZonasHumedas'));
    }

    public function horarios(): View
    {
        $diaZonasHumedas = (int) (DB::table('parametros')
            ->where('clave', 'dia_zonas_humedas')
            ->value('valor') ?? 3);

        return view('publico.horarios', compact('diaZonasHumedas'));
    }

    public function promociones(): View
    {
        $promociones = DB::table('vw_promociones_vigentes')
            ->orderBy('fecha_fin')
            ->get();

        return view('publico.promociones', compact('promociones'));
    }
}