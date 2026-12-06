<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class Transaccion
{
    public static function ejecutar(Closure $callback, ?int $usuarioId = null): mixed
    {
        return DB::transaction(function () use ($callback, $usuarioId) {
            $id = $usuarioId ?? Auth::id();

            if ($id !== null) {
                DB::statement("SELECT set_config('starfit.usuario_id', ?, true)", [(string) $id]);
            }

            return $callback();
        });
    }
}