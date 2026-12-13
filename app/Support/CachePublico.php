<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Claves del caché de las páginas públicas (PublicoController).
 * Cuando el administrador cambia planes, beneficios, promociones o parámetros,
 * se borra este caché para que el sitio público muestre el cambio al instante.
 * Por eso puede durar mucho (una hora): la página principal casi nunca necesita ir a Supabase.
 */
final class CachePublico
{
    public const PLANES = 'publico.planes';
    public const PROMOCIONES_INICIO = 'publico.promociones.inicio';
    public const PROMOCIONES_TODAS = 'publico.promociones.todas';
    public const DIA_ZONAS_HUMEDAS = 'publico.dia_zonas_humedas';

    /** Máximo de segundos que se guarda cada consulta pública. */
    public const SEGUNDOS = 3600;

    /**
     * Segundos de vida del caché: una hora, pero nunca más allá de la medianoche de Ecuador,
     * para que las promociones que empiezan o terminan ese día cambien a tiempo.
     */
    public static function segundos(): int
    {
        $ahora = now('America/Guayaquil');
        $hastaMedianoche = (int) $ahora->diffInSeconds($ahora->copy()->addDay()->startOfDay(), true);

        return max(60, min(self::SEGUNDOS, $hastaMedianoche));
    }

    public static function limpiar(): void
    {
        \App\Models\Plan::olvidarCatalogo();

        foreach ([self::PLANES, self::PROMOCIONES_INICIO, self::PROMOCIONES_TODAS, self::DIA_ZONAS_HUMEDAS] as $clave) {
            Cache::forget($clave);
        }
    }
}
