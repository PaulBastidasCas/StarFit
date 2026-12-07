<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RegistrarEntradaRequest;
use App\Models\Asistencia;
use App\Services\AsistenciaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AsistenciaController extends Controller
{
    public function __construct(
        private readonly AsistenciaService $asistenciaService,
    ) {}

    public function hoy(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));

        $asistencias = Asistencia::with(['cliente.usuario', 'cliente.membresiaActiva.plan', 'registradoPor'])
            ->whereDate('entrada_en', today())
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->whereHas('cliente', function ($q) use ($busqueda): void {
                    $q->where('nombres', 'ilike', "%{$busqueda}%")
                        ->orWhere('apellidos', 'ilike', "%{$busqueda}%")
                        ->orWhere('telefono', 'ilike', "%{$busqueda}%");
                });
            })
            ->orderByRaw('salida_en IS NOT NULL')
            ->orderByDesc('entrada_en')
            ->paginate(20)
            ->withQueryString();

        $enSala = Asistencia::whereDate('entrada_en', today())
            ->whereNull('salida_en')
            ->count();

        $aforo = $this->asistenciaService->aforoActual();

        return view('panel.asistencia.hoy', compact('asistencias', 'enSala', 'aforo', 'busqueda'));
    }

    public function entrada(RegistrarEntradaRequest $request): RedirectResponse
    {
        try {
            $this->asistenciaService->registrarEntrada(
                clienteId: (int) $request->validated('cliente_id'),
                usuarioId: (int) Auth::id(),
                area: (string) ($request->validated('area') ?: 'general'),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['cliente_id' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.asistencia.hoy')
            ->with('exito', 'Entrada registrada correctamente.');
    }

    public function salida(Asistencia $asistencia): RedirectResponse
    {
        try {
            $this->asistenciaService->registrarSalida(
                asistenciaId: $asistencia->id,
                usuarioId: (int) Auth::id(),
            );
        } catch (DomainException|QueryException $e) {
            return back()->withErrors(['asistencia' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.asistencia.hoy')
            ->with('exito', 'Salida registrada correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}