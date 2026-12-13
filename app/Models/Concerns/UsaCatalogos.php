<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Plan;
use App\Models\Relaciones\PerteneceACatalogo;
use App\Models\Usuario;

/**
 * Relaciones con el personal y con los planes que se resuelven desde un catálogo en caché
 * (ver PerteneceACatalogo): en los listados no cuestan consultas a la base.
 *
 *   public function registradoPor(): PerteneceACatalogo
 *   {
 *       return $this->perteneceAPersonal('registrado_por', __FUNCTION__);
 *   }
 */
trait UsaCatalogos
{
    /** Usuario del personal (admin, encargado o entrenador) que hizo la operación. */
    protected function perteneceAPersonal(string $columna, string $relacion): PerteneceACatalogo
    {
        return new PerteneceACatalogo((new Usuario)->newQuery(), $this, $columna, 'id', $relacion,
            static fn () => Usuario::personal());
    }

    protected function perteneceAPlan(string $relacion, string $columna = 'plan_id'): PerteneceACatalogo
    {
        return new PerteneceACatalogo((new Plan)->newQuery(), $this, $columna, 'id', $relacion,
            static fn () => Plan::catalogo());
    }
}
