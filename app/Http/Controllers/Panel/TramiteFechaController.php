<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\StoreTramiteFechaRequest;
use App\Models\SolicitudFechaNacimiento;
use App\Services\TramiteFechaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TramiteFechaController extends Controller
{
    public function __construct(
        private readonly TramiteFechaService $tramiteFechaService,
    ) {}

    public function index(Request $request): View
    {
        $estado = (string) $request->query('estado', '');

        $solicitudes = SolicitudFechaNacimiento::with(['cliente.usuario', 'solicitadaPor', 'revisadaPor'])
            ->when($estado !== '', fn ($q) => $q->where('estado', $estado))
            ->orderByRaw("CASE estado WHEN 'aprobada' THEN 1 WHEN 'pendiente' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('panel.tramites.index', compact('solicitudes', 'estado'));
    }

    public function store(StoreTramiteFechaRequest $request): RedirectResponse
    {
        try {
            $this->tramiteFechaService->solicitar(
                clienteId: (int) $request->validated('cliente_id'),
                usuarioId: (int) Auth::id(),
                fechaNueva: (string) $request->validated('fecha_nacimiento_nueva'),
                motivo: (string) $request->validated('motivo'),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['cliente_id' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.tramites.index')
            ->with('exito', 'Solicitud de cambio de fecha registrada y enviada a revisión.');
    }

    public function aplicar(Request $request, SolicitudFechaNacimiento $solicitud): RedirectResponse
    {
        $datos = $request->validate([
            'metodo_pago' => ['nullable', 'string', 'max:30'],
            'referencia'  => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->tramiteFechaService->aplicar(
                solicitudId: $solicitud->id,
                usuarioId: (int) Auth::id(),
                metodoPago: $datos['metodo_pago'] ?? null,
                referencia: $datos['referencia'] ?? null,
            );
        } catch (DomainException|QueryException $e) {
            return back()->withErrors(['tramite' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.tramites.index')
            ->with('exito', 'Cambio de fecha de nacimiento aplicado correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}