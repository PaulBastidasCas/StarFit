<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Transaccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class RegistroService
{
    /**
     * @param  array{
     *     nombres: string,
     *     apellidos: string,
     *     telefono: string,
     *     email: string,
     *     fecha_nacimiento: string,
     *     password: string
     * }  $datos
     */
    public function autorregistrar(array $datos): int
    {
        $passwordHash = Hash::make($datos['password']);

        // La función devuelve el id del CLIENTE creado (no el del usuario).
        return Transaccion::run(null, static function () use ($datos, $passwordHash): int {
            return (int) DB::selectOne(
                'SELECT starfit.fn_autorregistro_cliente(?, ?, ?::date, ?, ?, ?) AS cliente_id',
                [
                    $datos['nombres'],
                    $datos['apellidos'],
                    $datos['fecha_nacimiento'],
                    $datos['telefono'],
                    $datos['email'],
                    $passwordHash,
                ]
            )->cliente_id;
        });
    }
}