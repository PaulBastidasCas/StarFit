<?php

namespace App\Repositories\Eloquent;

use App\Models\Auditoria;
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use Illuminate\Support\Collection;

final class EloquentAuditoriaRepository implements AuditoriaRepositoryInterface
{
    public function listar(?string $tabla = null, ?int $usuarioAppId = null, int $limite = 50): Collection
    {
        return Auditoria::with('usuarioApp')
            ->when($tabla, fn ($q) => $q->where('tabla', $tabla))
            ->when($usuarioAppId, fn ($q) => $q->where('usuario_app_id', $usuarioAppId))
            ->orderByDesc('fecha')
            ->limit($limite)
            ->get();
    }
}