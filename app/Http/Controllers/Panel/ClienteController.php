<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\StoreClienteRequest;
use App\Http\Requests\Panel\UpdateClienteRequest;
use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ClienteService;
use App\Services\TramiteFechaService;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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
                        ->orWhereHas('usuario', fn($u) => $u->where('email', 'ilike', "%{$busqueda}%"));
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

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $clienteId = Transaccion::run((int) Auth::id(), static function () use ($datos): int {
                $rolClienteId = Rol::where('nombre', 'cliente')->value('id');

                $usuario = Usuario::create([
                    'rol_id'            => $rolClienteId,
                    'nombre'            => trim($datos['nombres'] . ' ' . $datos['apellidos']),
                    'email'             => $datos['correo'],
                    'password'          => Hash::make($datos['password'] ?? Str::random(16)),
                    'activo'            => true,
                    'email_verified_at' => now(),
                ]);

                $cliente = Cliente::create([
                    'usuario_id'              => $usuario->id,
                    'nombres'                 => $datos['nombres'],
                    'apellidos'               => $datos['apellidos'],
                    'fecha_nacimiento'        => $datos['fecha_nacimiento'],
                    'fecha_nac_verificada_en' => ! empty($datos['fecha_nacimiento_verificada']) ? now() : null,
                    'telefono'                => $datos['telefono'],
                    'correo'                  => $datos['correo'],
                    'activo'                  => true,
                ]);

                return $cliente->id;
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
                $cliente->update([
                    'nombres'   => $datos['nombres'],
                    'apellidos' => $datos['apellidos'],
                    'telefono'  => $datos['telefono'],
                    'correo'    => $datos['correo'],
                ]);

                if ($cliente->usuario) {
                    $cliente->usuario->update([
                        'nombre' => trim($datos['nombres'] . ' ' . $datos['apellidos']),
                        'email'  => $datos['correo'],
                    ]);
                }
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
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}
