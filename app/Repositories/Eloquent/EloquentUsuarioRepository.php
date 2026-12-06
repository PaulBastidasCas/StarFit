<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Auth\ActualizarUsuarioDTO;
use App\DTOs\Auth\AutorregistroClienteDTO;
use App\DTOs\Auth\CrearUsuarioDTO;
use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use App\Repositories\Contracts\UsuarioRepositoryInterface;
use App\Support\Transaccion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentUsuarioRepository implements UsuarioRepositoryInterface
{
    public function buscarPorEmail(string $email): ?Usuario
    {
        return Usuario::with('rol')
            ->where('email', mb_strtolower(trim($email)))
            ->first();
    }

    public function listar(?string $rol = null, ?string $busqueda = null): Collection
    {
        return Usuario::with(['rol', 'cliente'])
            ->when($rol, fn ($q) => $q->whereHas('rol', fn ($r) => $r->where('nombre', $rol)))
            ->when($busqueda, function ($q) use ($busqueda) {
                $term = '%' . trim($busqueda) . '%';
                $q->where(fn ($sub) => $sub->where('nombre', 'ILIKE', $term)->orWhere('email', 'ILIKE', $term));
            })
            ->orderBy('nombre')
            ->get();
    }

    public function registrarClientePublico(AutorregistroClienteDTO $dto, string $passwordHash): Usuario
    {
        return Transaccion::ejecutar(function () use ($dto, $passwordHash) {
            DB::selectOne(
                'SELECT starfit.fn_autorregistro_cliente(?, ?, ?::date, ?, ?, ?) AS cliente_id',
                [
                    $dto->nombres,
                    $dto->apellidos,
                    $dto->fechaNacimiento,
                    $dto->telefono,
                    mb_strtolower(trim($dto->correo)),
                    $passwordHash,
                ]
            );

            return Usuario::with(['rol', 'cliente'])
                ->where('email', mb_strtolower(trim($dto->correo)))
                ->firstOrFail();
        });
    }

    public function crearUsuario(CrearUsuarioDTO $dto, string $passwordHash): Usuario
    {
        return Transaccion::ejecutar(function () use ($dto, $passwordHash) {
            $rol = Rol::where('nombre', $dto->rolNombre)->firstOrFail();

            $usuario = Usuario::create([
                'rol_id' => $rol->id,
                'nombre' => $dto->nombre,
                'email' => mb_strtolower(trim($dto->email)),
                'password' => $passwordHash,
                'activo' => $dto->activo,
                'email_verified_at' => now(),
            ]);

            if ($dto->clienteIdAVincular !== null) {
                Cliente::whereKey($dto->clienteIdAVincular)->update([
                    'usuario_id' => $usuario->id,
                    'correo' => $usuario->email,
                ]);
            }

            return $usuario->load(['rol', 'cliente']);
        }, $dto->adminId);
    }

    public function actualizarUsuario(ActualizarUsuarioDTO $dto, ?string $passwordHash = null): Usuario
    {
        return Transaccion::ejecutar(function () use ($dto, $passwordHash) {
            $rol = Rol::where('nombre', $dto->rolNombre)->firstOrFail();
            $usuario = Usuario::findOrFail($dto->usuarioId);

            $datos = [
                'rol_id' => $rol->id,
                'nombre' => $dto->nombre,
                'email' => mb_strtolower(trim($dto->email)),
                'activo' => $dto->activo,
            ];

            if ($passwordHash !== null) {
                $datos['password'] = $passwordHash;
            }

            $usuario->update($datos);

            return $usuario->fresh(['rol', 'cliente']);
        }, $dto->adminId);
    }

    public function existeAdministradorActivo(): bool
    {
        return Usuario::whereHas('rol', fn ($q) => $q->where('nombre', 'admin'))
            ->where('activo', true)
            ->exists();
    }

    public function crearAdministradorInicial(string $nombre, string $email, string $passwordHash): Usuario
    {
        $rolAdmin = Rol::where('nombre', 'admin')->firstOrFail();

        return Usuario::create([
            'rol_id' => $rolAdmin->id,
            'nombre' => $nombre,
            'email' => mb_strtolower(trim($email)),
            'password' => $passwordHash,
            'activo' => true,
            'email_verified_at' => now(),
        ]);
    }
}