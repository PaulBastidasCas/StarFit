<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Membresia;
use App\Models\Parametro;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertaController extends Controller
{
    public function cumpleanos(Request $request): View
    {
        $hoy = now('America/Guayaquil');
        $diasAnticipacion = max(0, min(30, (int) $request->query('dias', 7)));

        $clientes = Cliente::with(['usuario', 'membresiaActiva.plan'])
            ->whereNotNull('fecha_nacimiento')
            ->get()
            ->filter(function (Cliente $cliente) use ($hoy, $diasAnticipacion): bool {
                $cumple = $cliente->fecha_nacimiento->copy()->year($hoy->year);
                if ($cumple->lt($hoy->copy()->startOfDay())) {
                    $cumple->addYear();
                }

                return $hoy->copy()->startOfDay()->diffInDays($cumple, false) <= $diasAnticipacion;
            })
            ->sortBy(function (Cliente $cliente) use ($hoy): int {
                $cumple = $cliente->fecha_nacimiento->copy()->year($hoy->year);
                if ($cumple->lt($hoy->copy()->startOfDay())) {
                    $cumple->addYear();
                }

                return (int) $hoy->copy()->startOfDay()->diffInDays($cumple, false);
            })
            ->values();

        return view('panel.alertas.cumpleanos', compact('clientes', 'diasAnticipacion'));
    }

    public function vencimientos(Request $request): View
    {
        $diasPorDefecto = (int) (Parametro::where('clave', 'dias_alerta_vencimiento')->value('valor') ?? 5);
        $dias = max(1, min(60, (int) $request->query('dias', $diasPorDefecto)));

        $hoy = now('America/Guayaquil')->toDateString();
        $limite = now('America/Guayaquil')->addDays($dias)->toDateString();

        $membresias = Membresia::with(['cliente.usuario', 'plan'])
            ->where('estado', 'activa')
            ->whereBetween('fecha_fin', [$hoy, $limite])
            ->orderBy('fecha_fin')
            ->get();

        return view('panel.alertas.vencimientos', compact('membresias', 'dias'));
    }
}