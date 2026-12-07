<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Support\PostgresErrorMapper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AbrirTurnoRequest;
use App\Http\Requests\Panel\CerrarTurnoRequest;
use App\Models\TurnoCaja;
use App\Services\CajaService;
use App\Services\TurnoCajaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TurnoCajaController extends Controller
{
    public function __construct(
        private readonly TurnoCajaService $turnoCajaService,
        private readonly CajaService $cajaService,
    ) {}

    public function index(): View
    {
        // Solo puede haber un turno abierto en todo el gimnasio (índice único en la base):
        // se muestra aunque lo haya abierto otro encargado, para que pueda cerrarlo al relevar.
        $turnoAbierto = TurnoCaja::with('abiertoPor')
            ->where('estado', 'abierto')
            ->latest('abierto_en')
            ->first();

        $resumenTurnoAbierto = $turnoAbierto
            ? $this->turnoCajaService->resumen($turnoAbierto->id)
            : null;

        $historialTurnos = TurnoCaja::with(['abiertoPor', 'cerradoPor', 'revisadoPor'])
            ->orderByDesc('abierto_en')
            ->paginate(15);

        $resumenDiario = $this->cajaService->resumenDiario();

        return view('panel.caja.index', compact(
            'turnoAbierto',
            'resumenTurnoAbierto',
            'historialTurnos',
            'resumenDiario',
        ));
    }

    public function abrir(AbrirTurnoRequest $request): RedirectResponse
    {
        try {
            $this->turnoCajaService->abrir(
                usuarioId: (int) Auth::id(),
                fondoInicial: number_format((float) $request->validated('fondo_inicial'), 2, '.', ''),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['caja' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.caja.index')
            ->with('exito', 'Turno de caja abierto correctamente.');
    }

    public function resumen(TurnoCaja $turno): View
    {
        $turno->load(['abiertoPor', 'cerradoPor', 'revisadoPor']);
        $resumen = $this->turnoCajaService->resumen($turno->id);

        return view('panel.caja.resumen', compact('turno', 'resumen'));
    }

    public function cerrar(CerrarTurnoRequest $request, TurnoCaja $turno): RedirectResponse
    {
        try {
            $this->turnoCajaService->cerrar(
                turnoId: $turno->id,
                usuarioId: (int) Auth::id(),
                efectivoContado: number_format((float) $request->validated('efectivo_contado'), 2, '.', ''),
                observacion: $request->validated('observacion'),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['caja' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.caja.resumen', $turno)
            ->with('exito', 'Turno de caja cerrado correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        return PostgresErrorMapper::mensaje($e);
    }
}