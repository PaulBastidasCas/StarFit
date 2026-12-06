<?php

namespace App\Repositories\Contracts;

use App\DTOs\Auth\ActualizarUsuarioDTO;
use App\DTOs\Auth\AutorregistroClienteDTO;
use App\DTOs\Auth\CrearUsuarioDTO;
use App\Models\Usuario;
use Illuminate\Support\Collection;

interface UsuarioRepositoryInterface
{
    public function buscarPorEmail(string $email): ?Usuario;
    public function listar(?string $rol = null, ?string $busqueda = null): Collection;
    public function registrarClientePublico(AutorregistroClienteDTO $dto, string $passwordHash): Usuario;
    public function crearUsuario(CrearUsuarioDTO $dto, string $passwordHash): Usuario;
    public function actualizarUsuario(ActualizarUsuarioDTO $dto, ?string $passwordHash = null): Usuario;
    public function existeAdministradorActivo(): bool;
    public function crearAdministradorInicial(string $nombre, string $email, string $passwordHash): Usuario;
}