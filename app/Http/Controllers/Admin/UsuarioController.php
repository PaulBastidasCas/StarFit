<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUsuarioRequest;
use App\Http\Requests\Admin\UpdateUsuarioRequest;
use App\Models\Rol;
use App\Models\Usuario;
use App\Support\Transaccion;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q', ''));
        $rolId = (string) $request->query('rol_id', '');

        $usuarios = Usuario::with('rol')
            ->when($rolId !== '', fn ($q) => $q->where('rol_id', (int) $rolId))
            ->when($busqueda !== '', function ($q) use ($busqueda): void {
                $q->where(function ($sub) use ($busqueda): void {
                    $sub->where('nombre', 'ilike', "%{$busqueda}%")
                        ->orWhere('email', 'ilike', "%{$busqueda}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        $roles = Rol::orderBy('id')->get();

        return view('admin.usuarios.index', compact('usuarios', 'roles', 'busqueda', 'rolId'));
    }

    public function create(): View
    {
        $roles = Rol::orderBy('id')->get();

        return view('admin.usuarios.create', compact('roles'));
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($datos): void {
                Usuario::create([
                    'rol_id'            => (int) $datos['rol_id'],
                    'nombre'            => $datos['nombre'],
                    'email'             => $datos['email'],
                    'password'          => Hash::make($datos['password']),
                    'activo'            => (bool) ($datos['activo'] ?? true),
                    'email_verified_at' => now(),
                ]);
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['email' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.usuarios.index')
            ->with('exito', 'Usuario creado correctamente.');
    }

    public function edit(Usuario $usuario): View
    {
        $roles = Rol::orderBy('id')->get();

        return view('admin.usuarios.edit', compact('usuario', 'roles'));
    }

    public function update(UpdateUsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        $datos = $request->validated();

        try {
            Transaccion::run((int) Auth::id(), static function () use ($usuario, $datos): void {
                $payload = [
                    'rol_id' => (int) $datos['rol_id'],
                    'nombre' => $datos['nombre'],
                    'email'  => $datos['email'],
                    'activo' => (bool) ($datos['activo'] ?? false),
                ];

                if (! empty($datos['password'])) {
                    $payload['password'] = Hash::make($datos['password']);
                }

                $usuario->update($payload);
            });
        } catch (DomainException|QueryException $e) {
            return back()
                ->withInput()
                ->withErrors(['email' => $this->extraerMensajeNegocio($e)]);
        }

        return redirect()->route('admin.usuarios.index')
            ->with('exito', 'Usuario actualizado correctamente.');
    }

    public function toggleActivo(Usuario $usuario): RedirectResponse
    {
        if ($usuario->id === Auth::id()) {
            return back()->withErrors(['usuario' => 'No puede desactivar su propia cuenta.']);
        }

        try {
            Transaccion::run((int) Auth::id(), static function () use ($usuario): void {
                $usuario->update(['activo' => ! $usuario->activo]);
            });
        } catch (DomainException|QueryException $e) {
            return back()->withErrors(['usuario' => $this->extraerMensajeNegocio($e)]);
        }

        return back()->with('exito', 'Estado del usuario actualizado correctamente.');
    }

    private function extraerMensajeNegocio(DomainException|QueryException $e): string
    {
        if ($e instanceof QueryException && preg_match('/ERROR:\s*(.+?)(?:\n|CONTEXT:|$)/u', $e->getMessage(), $m)) {
            return trim($m[1]);
        }

        return $e->getMessage();
    }
}