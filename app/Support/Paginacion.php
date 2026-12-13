<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;

/**
 * paginar(): igual que paginate(), pero en UNA consulta en lugar de dos.
 *
 * paginate() pregunta primero "select count(*)" y luego trae la página: dos viajes a Supabase.
 * paginar() trae la página y el total juntos con count(*) OVER (), una función de ventana de
 * PostgreSQL. Si la consulta usa DISTINCT o UNION (donde la ventana contaría mal), o si se pide
 * una página vacía después de la última, usa paginate() de siempre.
 *
 *   Cliente::orderBy('apellidos')->paginar(25)->withQueryString();
 */
final class Paginacion
{
    private const COLUMNA_TOTAL = '__total_filas';

    public static function registrar(): void
    {
        $paginar = static fn (EloquentBuilder|QueryBuilder $consulta, int $porPagina, string $nombre)
            => self::paginar($consulta, $porPagina, $nombre);

        EloquentBuilder::macro('paginar', function (int $porPagina = 15, string $nombre = 'page') use ($paginar) {
            /** @var EloquentBuilder $this */
            return $paginar($this, $porPagina, $nombre);
        });

        QueryBuilder::macro('paginar', function (int $porPagina = 15, string $nombre = 'page') use ($paginar) {
            /** @var QueryBuilder $this */
            return $paginar($this, $porPagina, $nombre);
        });
    }

    private static function paginar(EloquentBuilder|QueryBuilder $consulta, int $porPagina, string $nombre): LengthAwarePaginator
    {
        $pagina = max(1, (int) Paginator::resolveCurrentPage($nombre));
        $base = $consulta instanceof EloquentBuilder ? $consulta->getQuery() : $consulta;

        $columnas = $base->columns ?: ['*'];

        if ($base->distinct || ! empty($base->unions)) {
            // Con DISTINCT o UNION se cuenta sobre la consulta completa (paginate() contaría filas repetidas).
            $total = $base->newQuery()
                ->fromSub($base->cloneWithout(['orders', 'limit', 'offset'])->cloneWithoutBindings(['order']), 'paginar_sub')
                ->count();

            return $consulta->paginate($porPagina, $columnas, $nombre, $pagina, $total);
        }

        $copia = clone $consulta;
        $baseCopia = $copia instanceof EloquentBuilder ? $copia->getQuery() : $copia;
        if (empty($baseCopia->columns)) {
            $baseCopia->select('*');     // selectRaw solo no agrega las columnas de la tabla
        }

        $filas = $copia
            ->selectRaw('count(*) OVER () AS '.self::COLUMNA_TOTAL)
            ->forPage($pagina, $porPagina)
            ->get();

        if ($filas->isEmpty() && $pagina > 1) {
            return $consulta->paginate($porPagina, $columnas, $nombre, $pagina);
        }

        $total = 0;
        foreach ($filas as $fila) {
            if ($fila instanceof Model) {
                $total = (int) $fila->getAttribute(self::COLUMNA_TOTAL);
                $fila->setRawAttributes(Arr::except($fila->getAttributes(), [self::COLUMNA_TOTAL]), true);
            } else {
                $total = (int) $fila->{self::COLUMNA_TOTAL};
                unset($fila->{self::COLUMNA_TOTAL});
            }
        }

        return new LengthAwarePaginator($filas, $total, $porPagina, $pagina, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => $nombre,
        ]);
    }
}
