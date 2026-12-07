<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\MejorarMembresiaRequest;
use App\Http\Requests\Panel\RegistrarPagoMembresiaRequest;
use App\Http\Requests\Panel\StoreMembresiaRequest;
use App\Models\Cliente;
use App\Models\Membresia;
use App\Models\Plan;
use App\Services\MembresiaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MembresiaController extends Controller
{
    public function __construct(
        private readonly MembresiaService $membresiaService,
    ) {}

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $estado = (string) $request->query('estado', '');

        $membresias = Membresia::with(['cliente.usuario', 'plan', 'pagos'])
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->whereHas('cliente', function ($q) use ($busqueda): void {
                    $q->where('nombres', 'ilike', "%{$busqueda}%")
                        ->orWhere('apellidos', 'ilike', "%{$busqueda}%")
                        ->orWhere('telefono', 'ilike', "%{$busqueda}%");
                });
            })
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('panel.membresias.index', compact('membresias', 'busqueda', 'estado'));
    }

    public function create(Request $request): View
    {
        $planes = Plan::where('activo', true)
            ->orderBy('duracion_dias')
            ->get();

        $clienteSeleccionado = $request->filled('cliente_id')
            ? Cliente::with('usuario')->find($request->integer('cliente_id'))
            : null;

        return view('panel.membresias.create', compact('planes', 'clienteSeleccionado'));
    }

    public function store(StoreMembresiaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->membresiaService->asignar(
                clienteId: (int) $datos['cliente_id'],
                planId: (int) $datos['plan_id'],
                usuarioId: (int) Auth::id(),
                montoPagado: number_format((float) $datos['monto_pagado'], 2, '.', ''),
                metodoPago: (string) $datos['metodo_pago'],
                referencia: $datos['referencia'] ?? null,
                observacion: $datos['observacion'] ?? null,
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['membresia' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.clientes.show', (int) $datos['cliente_id'])
            ->with('exito', 'Membresía asignada y pago registrado correctamente.');
    }

    public function registrarPago(RegistrarPagoMembresiaRequest $request, Membresia $membresia): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->membresiaService->registrarPago(
                membresiaId: $membresia->id,
                usuarioId: (int) Auth::id(),
                monto: number_format((float) $datos['monto'], 2, '.', ''),
                metodoPago: (string) $datos['metodo_pago'],
                referencia: $datos['referencia'] ?? null,
                observacion: $datos['observacion'] ?? null,
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['pago' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.clientes.show', $membresia->cliente_id)
            ->with('exito', 'Abono registrado correctamente.');
    }

    public function formMejorar(Membresia $membresia): View
    {
        $membresia->load(['cliente.usuario', 'plan', 'pagos']);

        $planesDisponibles = Plan::where('activo', true)
            ->where('id', '!=', $membresia->plan_id)
            ->orderBy('precio')
            ->get();

        return view('panel.membresias.mejorar', compact('membresia', 'planesDisponibles'));
    }

    public function cotizarMejora(Request $request, Membresia $membresia): JsonResponse
    {
        $datos = $request->validate([
            'plan_nuevo_id' => ['required', 'integer', 'exists:planes,id'],
        ]);

        try {
            $cotizacion = $this->membresiaService->cotizarMejora(
                membresiaId: $membresia->id,
                planNuevoId: (int) $datos['plan_nuevo_id'],
            );
        } catch (DomainException|QueryException $e) {
            return response()->json([
                'message' => $this->extraerMensajeNegocio($e),
            ], 422);
        }

        return response()->json($cotizacion);
    }

    public function mejorar(MejorarMembresiaRequest $request, Membresia $membresia): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->membresiaService->mejorar(
                membresiaId: $membresia->id,
                planNuevoId: (int) $datos['plan_nuevo_id'],
                usuarioId: (int) Auth::id(),
                montoPagado: number_format((float) $datos['monto_pagado'], 2, '.', ''),
                metodoPago: (string) $datos['metodo_pago'],
                referencia: $datos['referencia'] ?? null,
                observacion: $datos['observacion'] ?? null,
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['mejora' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.clientes.show', $membresia->cliente_id)
            ->with('exito', 'Mejora de plan aplicada correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}