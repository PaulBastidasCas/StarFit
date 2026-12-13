<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Reglas de validación que deben coincidir con los dominios de la base (starfit_supabase_v2.sql).
 */
final class Reglas
{
    /** Dominio d_email: exige un dominio con extensión (rechaza, por ejemplo, «ana@localhost»). */
    public const EMAIL = 'regex:/^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/';
}
