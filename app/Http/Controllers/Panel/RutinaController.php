<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Support\PostgresErrorMapper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\StoreRutinaRequest;
use App\Http\Requests\Panel\UpdateRutinaRequest;
use App\Models\Cliente;
use App\Models\DetalleRutina;
use App\Models\Rutina;
use App\Support\Transaccion;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RutinaController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));

        $rutinas = Rutina::with(['cliente.usuario', 'entrenador'])
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where('nombre', 'ilike', "%{$busqueda}%")
                    ->orWhereHas('cliente', function ($q) use ($busqueda): void {
                        $q->where('nombres', 'ilike', "%{$busqueda}%")
                            ->orWhere('apellidos', 'ilike', "%{$busqueda}%");
                    });
            })
            ->orderByDesc('semana_inicio')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('panel.rutinas.index', compact('rutinas', 'busqueda'));
    }

    public function create(Request $request): View
    {
        $clienteSeleccionado = $request->filled('cliente_id')
            ? Cliente::with('usuario')->find((int) $request->query('cliente_id'))
            : null;

        return view('panel.rutinas.create', compact('clienteSeleccionado'));
    }

    public function store(StoreRutinaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $usuarioId = (int) Auth::id();

        try {
            $rutina = Transaccion::run($usuarioId, static function () use ($datos, $usuarioId): Rutina {
                $rutina = Rutina::create([
                    'cliente_id'       => (int) $datos['cliente_id'],
                    'usuario_id'       => $usuarioId,
                    'nombre'           => $datos['nombre'],
                    'objetivo'         => $datos['objetivo'] ?? null,
                    'semana_inicio'    => $datos['semana_inicio'],
                    'duracion_semanas' => (int) $datos['duracion_semanas'],
                ]);

                foreach (array_values($datos['detalles']) as $orden => $detalle) {
                    DetalleRutina::create([
                        'rutina_id'    => $rutina->id,
                        'dia_semana'   => (int) $detalle['dia_semana'],
                        'orden'        => $orden + 1,
                        'ejercicio'    => $detalle['ejercicio'],
                        'series'       => (int) $detalle['series'],
                        'repeticiones' => (int) $detalle['repeticiones'],
                    ]);
                }

                return $rutina;
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['rutina' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.rutinas.show', $rutina)
            ->with('exito', 'Rutina creada correctamente.');
    }

    public function show(Rutina $rutina): View
    {
        $rutina->load(['cliente.usuario', 'entrenador', 'detalles']);
        $detallesPorDia = $rutina->detalles->groupBy('dia_semana');

        return view('panel.rutinas.show', compact('rutina', 'detallesPorDia'));
    }

    public function edit(Rutina $rutina): View
    {
        $rutina->load(['cliente.usuario', 'detalles']);

        return view('panel.rutinas.edit', compact('rutina'));
    }

    public function update(UpdateRutinaRequest $request, Rutina $rutina): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($rutina, $datos): void {
                $rutina->update([
                    'nombre'           => $datos['nombre'],
                    'objetivo'         => $datos['objetivo'] ?? null,
                    'semana_inicio'    => $datos['semana_inicio'],
                    'duracion_semanas' => (int) $datos['duracion_semanas'],
                ]);

                $rutina->detalles()->delete();

                foreach (array_values($datos['detalles']) as $orden => $detalle) {
                    DetalleRutina::create([
                        'rutina_id'    => $rutina->id,
                        'dia_semana'   => (int) $detalle['dia_semana'],
                        'orden'        => $orden + 1,
                        'ejercicio'    => $detalle['ejercicio'],
                        'series'       => (int) $detalle['series'],
                        'repeticiones' => (int) $detalle['repeticiones'],
                    ]);
                }
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['rutina' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.rutinas.show', $rutina)
            ->with('exito', 'Rutina actualizada correctamente.');
    }

    public function destroy(Rutina $rutina): RedirectResponse
    {
        try {
            Transaccion::run((int) Auth::id(), static function () use ($rutina): void {
                $rutina->detalles()->delete();
                $rutina->delete();
            });
        } catch (DomainException|QueryException $e) {
            return back()->withErrors(['rutina' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.rutinas.index')
            ->with('exito', 'Rutina eliminada correctamente.');
    }

    public function pdf(Rutina $rutina): Response
    {
        $rutina->load(['cliente.usuario', 'entrenador', 'detalles']);
        $detallesPorDia = $rutina->detalles->groupBy('dia_semana');

        // RF-09: exportar la rutina a PDF (barryvdh/laravel-dompdf).
        return Pdf::loadView('panel.rutinas.pdf', compact('rutina', 'detallesPorDia'))
            ->setPaper('a4')
            ->stream("rutina-{$rutina->id}.pdf");
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        return PostgresErrorMapper::mensaje($e);
    }
}