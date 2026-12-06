<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;

interface AuditoriaRepositoryInterface
{
    public function listar(?string $tabla = null, ?int $usuarioAppId = null, int $limite = 50): Collection;
}