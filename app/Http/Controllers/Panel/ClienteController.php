<?php

namespace App\Http\Controllers\Panel;

use App\Support\PostgresErrorMapper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\StoreClienteRequest;
use App\Http\Requests\Panel\UpdateClienteRequest;
use App\Models\Cliente;
use App\Services\ClienteService;
use App\Services\TramiteFechaService;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function __construct(
        private readonly ClienteService $clienteService,
        private readonly TramiteFechaService $tramiteFechaService,
    ) {}

    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $estado = (string) $request->query('estado', '');

        $clientes = Cliente::with(['usuario', 'membresiaActiva.plan'])
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where(function ($q) use ($busqueda): void {
                    $q->where('nombres', 'ilike', "%{$busqueda}%")
                        ->orWhere('apellidos', 'ilike', "%{$busqueda}%")
                        ->orWhere('telefono', 'ilike', "%{$busqueda}%")
                        ->orWhere('correo', 'ilike', "%{$busqueda}%");
                });
            })
            ->when($estado === 'activos', fn($q) => $q->whereHas('membresiaActiva'))
            ->when($estado === 'sin_membresia', fn($q) => $q->whereDoesntHave('membresiaActiva'))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->paginate(15)
            ->withQueryString();

        return view('panel.clientes.index', compact('clientes', 'busqueda', 'estado'));
    }

    public function show(Cliente $cliente): View
    {
        $cliente->load([
            'usuario',
            'membresias' => fn ($q) => $q->with(['plan', 'pagos'])->orderByDesc('fecha_inicio'),
            'asistencias' => fn ($q) => $q->orderByDesc('entrada_en')->limit(15),
            'rutinaActiva.detalles',
            'solicitudesFecha' => fn ($q) => $q->orderByDesc('created_at'),
        ]);

        return view('panel.clientes.show', compact('cliente'));
    }

    public function create(): View
    {
        return view('panel.clientes.create');
    }

    /**
     * Registro en recepción (RF-CLI): crea solo la ficha del cliente, sin cuenta de acceso.
     * La base marca el origen «recepcion» y la fecha de nacimiento como verificada por quien registra.
     * Las cuentas de cliente nacen del autorregistro o las crea el administrador (regla v2.2 de la base).
     */
    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $clienteId = Transaccion::run((int) Auth::id(), static function () use ($datos): int {
                return Cliente::create([
                    'nombres'          => $datos['nombres'],
                    'apellidos'        => $datos['apellidos'],
                    'fecha_nacimiento' => $datos['fecha_nacimiento'],
                    'telefono'         => $datos['telefono'],
                    'correo'           => $datos['correo'],
                    'activo'           => true,
                ])->id;
            });
        } catch (DomainException | QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['correo' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.clientes.show', $clienteId)
            ->with('exito', 'Cliente registrado correctamente.');
    }

    public function edit(Cliente $cliente): View
    {
        $cliente->load('usuario');

        return view('panel.clientes.edit', compact('cliente'));
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($cliente, $datos): void {
                // Si el cliente tiene cuenta, el correo se cambia en la cuenta: la base lo copia a la ficha
                // (trigger de sincronización) y exige que ambos coincidan.
                if ($cliente->usuario) {
                    $cliente->usuario->update([
                        'nombre' => trim($datos['nombres'] . ' ' . $datos['apellidos']),
                        'email'  => $datos['correo'],
                    ]);
                    $cliente->refresh();
                }

                $cliente->update([
                    'nombres'   => $datos['nombres'],
                    'apellidos' => $datos['apellidos'],
                    'telefono'  => $datos['telefono'],
                    'correo'    => $datos['correo'],
                ]);
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['correo' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.clientes.show', $cliente)
            ->with('exito', 'Datos de contacto actualizados correctamente.');
    }

    public function verificarFecha(Cliente $cliente): RedirectResponse
    {
        try {
            $this->tramiteFechaService->verificar(
                clienteId: $cliente->id,
                usuarioId: (int) Auth::id(),
            );
        } catch (DomainException | QueryException $e) {
            return back()->withErrors(['fecha_nacimiento' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('panel.clientes.show', $cliente)
            ->with('exito', 'Fecha de nacimiento verificada correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        return PostgresErrorMapper::mensaje($e);
    }
}
