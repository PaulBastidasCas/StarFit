<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\Usuario;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Proveedor de usuarios de Laravel que guarda en caché (2 minutos) al usuario con sesión iniciada.
 *
 * Sin esto, cada página hacía "select * from usuarios where id = ?" solo para saber quién es el
 * usuario: un viaje a Supabase (~100 ms) por petición. La copia se borra en cuanto el usuario se
 * modifica desde la app (Usuario::booted → olvidarCaches), así que desactivar una cuenta o cambiarle
 * el rol se aplica de inmediato. La contraseña nunca se guarda en caché.
 */
final class ProveedorUsuarios extends EloquentUserProvider
{
    private const SEGUNDOS = 120;

    public function retrieveById($identifier)
    {
        if (! is_numeric($identifier)) {
            return parent::retrieveById($identifier);
        }

        $id = (int) $identifier;

        $atributos = Cache::remember(Usuario::claveCache($id), self::SEGUNDOS, function () use ($id): ?array {
            $usuario = $this->newModelQuery()->whereKey($id)->first();

            return $usuario === null ? null : Arr::except($usuario->getAttributes(), ['password']);
        });

        return $atributos === null ? null : $this->createModel()->newFromBuilder($atributos);
    }
}
