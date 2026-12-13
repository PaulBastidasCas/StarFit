<?php

declare(strict_types=1);

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;

/**
 * Conector de PostgreSQL de Laravel con una opción más en la cadena de conexión: gssencmode.
 *
 * libpq (la librería que usa PHP para hablar con PostgreSQL) intenta por defecto cifrar con
 * Kerberos/GSSAPI antes que con TLS. Supabase no usa Kerberos, así que ese intento solo agrega un
 * viaje de red, y en equipos con Kerberos configurado (Fedora trae sssd-kcm) puede quedarse
 * esperando varios segundos al buscar credenciales. Con gssencmode=disable se va directo a TLS.
 */
final class ConectorPostgres extends PostgresConnector
{
    /** @param array<string, mixed> $config */
    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);
        $modo = $config['gssencmode'] ?? null;

        return in_array($modo, ['disable', 'prefer', 'require'], true)
            ? "{$dsn};gssencmode={$modo}"
            : $dsn;
    }
}
