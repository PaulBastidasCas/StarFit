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
     *     cedula: string,
     *     telefono?: string|null,
     *     email: string,
     *     fecha_nacimiento: string,
     *     password: string
     * }  $datos
     */
    public function autorregistrar(array $datos): object
    {
        $passwordHash = Hash::make($datos['password']);

        return Transaccion::run(null, static function () use ($datos, $passwordHash): object {
            return DB::selectOne(
                'SELECT * FROM starfit.fn_autorregistro_cliente(?, ?, ?, ?, ?, ?::date, ?)',
                [
                    $datos['nombres'],
                    $datos['apellidos'],
                    $datos['cedula'],
                    $datos['telefono'] ?? null,
                    $datos['email'],
                    $datos['fecha_nacimiento'],
                    $passwordHash,
                ]
            );
        });
    }
}