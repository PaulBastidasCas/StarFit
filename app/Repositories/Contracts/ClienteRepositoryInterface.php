<?php

namespace App\Repositories\Contracts;

use App\DTOs\Clientes\ClienteDTO;
use App\Models\Cliente;
use Illuminate\Support\Collection;

interface ClienteRepositoryInterface
{
    public function buscar(?string $texto = null, ?string $semaforo = null, int $limite = 25, int $offset = 0): Collection;
    public function obtenerEstado(int $clienteId): ?object;
    public function crearEnRecepcion(ClienteDTO $dto, int $usuarioId): Cliente;
    public function actualizar(int $clienteId, ClienteDTO $dto, int $usuarioId): Cliente;
    public function verificarFechaNacimiento(int $clienteId, int $usuarioId): void;
    public function cumpleanosMes(): Collection;
    public function alertasVencimiento(): Collection;
}
