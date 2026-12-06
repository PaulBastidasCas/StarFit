<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

final class Transaccion
{
    /**
     * @template T
     * @param  int|null  $usuarioId  ID del usuario autenticado (null para procesos del sistema/anónimos)
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function run(?int $usuarioId, Closure $callback): mixed
    {
        return DB::transaction(static function () use ($usuarioId, $callback): mixed {
            if ($usuarioId !== null) {
                DB::statement(
                    "SELECT set_config('starfit.usuario_id', ?, true)",
                    [(string) $usuarioId]
                );
            }

            return $callback();
        });
    }
}