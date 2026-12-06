<?php

namespace App\DTOs\Clientes;

final readonly class ClienteDTO
{
    public function __construct(
        public string $nombres,
        public string $apellidos,
        public string $telefono,
        public string $correo,
        public ?string $fechaNacimiento = null,
        public bool $activo = true,
    ) {}
}