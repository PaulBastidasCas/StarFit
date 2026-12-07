<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelarMembresiaRequest;
use App\Http\Requests\Admin\RevisarTramiteRequest;
use App\Http\Requests\Admin\RevisarTurnoRequest;
use App\Models\Membresia;
use App\Models\SolicitudFechaNacimiento;
use App\Models\TurnoCaja;
use App\Services\MembresiaService;
use App\Services\TramiteFechaService;
use App\Services\TurnoCajaService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RevisionController extends Controller
{
    public function __construct(
        private readonly TramiteFechaService $tramiteFechaService,
        private readonly TurnoCajaService $turnoCajaService,
        private readonly MembresiaService $membresiaService,
    ) {}

    public function index(): View
    {
        $tramitesPendientes = SolicitudFechaNacimiento::with(['cliente.usuario', 'solicitadaPor'])
            ->where('estado', 'pendiente')
            ->orderBy('created_at')
            ->get();

        $turnosPendientes = TurnoCaja::with(['abiertoPor', 'cerradoPor'])
            ->where('estado', 'cerrado')
            ->whereNull('revisado_por')
            ->orderByDesc('cerrado_en')
            ->get();

        $membresiasCancelables = Membresia::with(['cliente.usuario', 'plan'])
            ->whereIn('estado', ['activa', 'pendiente'])
            ->orderByDesc('fecha_inicio')
            ->limit(25)
            ->get();

        return view('admin.revisiones.index', compact(
            'tramitesPendientes',
            'turnosPendientes',
            'membresiasCancelables',
        ));
    }

    public function revisarTramite(RevisarTramiteRequest $request, SolicitudFechaNacimiento $solicitud): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $this->tramiteFechaService->revisar(
                solicitudId: $solicitud->id,
                adminId: (int) Auth::id(),
                aprobar: (bool) $datos['aprobar'],
                observacion: $datos['observacion'] ?? null,
                exonerar: (bool) ($datos['exonerar'] ?? false),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['tramite' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.revisiones.index')
            ->with('exito', 'Solicitud de cambio de fecha revisada correctamente.');
    }

    public function revisarTurno(RevisarTurnoRequest $request, TurnoCaja $turno): RedirectResponse
    {
        try {
            $this->turnoCajaService->revisar(
                turnoId: $turno->id,
                adminId: (int) Auth::id(),
                observacion: $request->validated('observacion'),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['turno' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.revisiones.index')
            ->with('exito', 'Turno de caja marcado como revisado.');
    }

    public function cancelarMembresia(CancelarMembresiaRequest $request, Membresia $membresia): RedirectResponse
    {
        try {
            $this->membresiaService->cancelar(
                membresiaId: $membresia->id,
                adminId: (int) Auth::id(),
                motivo: (string) $request->validated('motivo'),
            );
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['membresia' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.revisiones.index')
            ->with('exito', 'Membresía cancelada correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}