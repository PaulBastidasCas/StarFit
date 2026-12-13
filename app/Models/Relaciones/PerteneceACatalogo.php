<?php

declare(strict_types=1);

namespace App\Models\Relaciones;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un belongsTo que primero busca en un catálogo en caché (por ejemplo, el personal del gimnasio o
 * los planes) y solo consulta la base si falta algún registro.
 *
 * Por qué: cada consulta a Supabase es un viaje de red (~100 ms desde Ecuador). En un listado,
 * "registrado por", "abierto por", "plan"... eran una consulta cada uno aunque siempre sean los
 * mismos pocos registros. Con el catálogo, with('registradoPor') no va a la base.
 *
 * Se usa igual que belongsTo: with('plan'), $membresia->plan, etc.
 *
 * @template TRelated of Model
 * @template TDeclaring of Model
 *
 * @extends BelongsTo<TRelated, TDeclaring>
 */
final class PerteneceACatalogo extends BelongsTo
{
    /** @var array<int, int|string> */
    private array $clavesPedidas = [];

    /**
     * @param  Builder<TRelated>  $query
     * @param  Closure(): Collection<int|string, TRelated>  $catalogo  registros indexados por su clave
     */
    public function __construct(Builder $query, Model $child, string $foreignKey, string $ownerKey, string $relationName,
                                private readonly Closure $catalogo)
    {
        parent::__construct($query, $child, $foreignKey, $ownerKey, $relationName);
    }

    public function addEagerConstraints(array $models)
    {
        $this->clavesPedidas = array_values(array_unique($this->getEagerModelKeys($models)));

        parent::addEagerConstraints($models);
    }

    public function getEager()
    {
        $catalogo = ($this->catalogo)();
        $encontrados = [];

        foreach ($this->clavesPedidas as $clave) {
            $modelo = $catalogo->get($clave);
            if ($modelo === null) {
                return parent::getEager();      // falta alguno: se consulta la base como siempre
            }
            $encontrados[] = $modelo;
        }

        $coleccion = $this->related->newCollection($encontrados);

        // Relaciones anidadas (p. ej. with('plan.beneficios')) se cargan igual que con la consulta normal.
        if ($coleccion->isNotEmpty()) {
            $this->getQuery()->eagerLoadRelations($coleccion->all());
        }

        return $coleccion;
    }

    public function getResults()
    {
        $clave = $this->getForeignKeyFrom($this->child);

        if ($clave !== null && ($modelo = ($this->catalogo)()->get($clave)) !== null) {
            return $modelo;
        }

        return parent::getResults();
    }
}
