<?php

namespace App\DTOs\Auth;

final readonly class ActualizarUsuarioDTO
{
    public function __construct(
        public int $adminId,
        public int $usuarioId,
        public string $rolNombre,
        public string $nombre,
        public string $email,
        public bool $activo,
        public ?string $passwordPlano = null,
    ) {}
}