<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CajaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CajaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
    ) {}

    public function index(Request $request): View
    {
        $datos = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $fecha = $datos['fecha'] ?? now('America/Guayaquil')->toDateString();
        $resumen = $this->cajaService->resumenDiario($fecha);

        return view('admin.informes.caja', compact('resumen', 'fecha'));
    }
}