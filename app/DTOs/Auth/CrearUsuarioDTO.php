<?php

namespace App\DTOs\Auth;

final readonly class CrearUsuarioDTO
{
    public function __construct(
        public int $adminId,
        public string $rolNombre,
        public string $nombre,
        public string $email,
        public string $passwordPlano,
        public bool $activo = true,
        public ?int $clienteIdAVincular = null,
    ) {}
}