<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\PortalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(
        private readonly PortalService $portalService,
    ) {}

    public function miMembresia(): View
    {
        $membresia = $this->portalService->miMembresia((int) Auth::id());

        if ($membresia && isset($membresia->beneficios) && is_string($membresia->beneficios)) {
            $membresia->beneficios = json_decode($membresia->beneficios, true);
        }

        return view('cliente.mi-membresia', compact('membresia'));
    }

    public function historialPagos(): View
    {
        $pagos = $this->portalService->historialPagos((int) Auth::id());

        return view('cliente.historial-pagos', compact('pagos'));
    }

    public function misCompras(): View
    {
        $compras = collect($this->portalService->misCompras((int) Auth::id()))
            ->map(function (object $compra): object {
                if (isset($compra->productos) && is_string($compra->productos)) {
                    $compra->productos = json_decode($compra->productos, true);
                }

                return $compra;
            });

        return view('cliente.mis-compras', compact('compras'));
    }

    public function miRutina(): View
    {
        $filas = collect($this->portalService->miRutina((int) Auth::id()));

        $rutina = $filas->first();
        $ejerciciosPorDia = $filas->groupBy('dia_semana');

        return view('cliente.mi-rutina', compact('rutina', 'ejerciciosPorDia'));
    }

    public function misAsistencias(): View
    {
        $asistencias = $this->portalService->misAsistencias((int) Auth::id());

        return view('cliente.mi-asistencia', compact('asistencias'));
    }
}