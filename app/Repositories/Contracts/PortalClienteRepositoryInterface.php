<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface PortalClienteRepositoryInterface
{
    public function miMembresia(int $usuarioId): ?object;
    public function misPagos(int $usuarioId): Collection;
    public function miRutina(int $usuarioId): Collection;
    public function misCompras(int $usuarioId): Collection;
    public function misAsistencias(int $usuarioId): Collection;
}