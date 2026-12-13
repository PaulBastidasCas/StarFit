<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo con APP_DEBUG=true: agrega la cabecera Server-Timing con el tiempo total de la petición y el
 * tiempo y número de consultas a la base. Se ve en el navegador: F12 → Red → la petición → Tiempos.
 * Sirve para saber si una página lenta lo es por la base de datos o por otra cosa.
 */
final class MedirTiempos
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.debug')) {
            return $next($request);
        }

        $consultas = 0;
        $msBase = 0.0;

        DB::listen(static function (QueryExecuted $consulta) use (&$consultas, &$msBase): void {
            $consultas++;
            $msBase += $consulta->time;
        });

        $response = $next($request);

        $inicio = defined('LARAVEL_START') ? LARAVEL_START : $request->server('REQUEST_TIME_FLOAT');
        $msTotal = (microtime(true) - (float) $inicio) * 1000;

        $response->headers->set('Server-Timing', sprintf(
            'db;dur=%.1f;desc="Base de datos: %d consulta%s", total;dur=%.1f;desc="Total en Laravel"',
            $msBase, $consultas, $consultas === 1 ? '' : 's', $msTotal,
        ));

        return $response;
    }
}
