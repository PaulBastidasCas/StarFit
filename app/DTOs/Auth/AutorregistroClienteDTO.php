<?php

namespace App\DTOs\Auth;

final readonly class AutorregistroClienteDTO
{
    public function __construct(
        public string $nombres,
        public string $apellidos,
        public string $fechaNacimiento,
        public string $telefono,
        public string $correo,
        public string $passwordPlano,
    ) {}
}