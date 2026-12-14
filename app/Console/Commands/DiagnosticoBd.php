<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

/**
 * Mide dónde se va el tiempo entre Laravel y Supabase: DNS, conexión TCP, conexión completa
 * (TLS + autenticación) y cada consulta. Revisa además la configuración que más influye en la
 * velocidad y da recomendaciones concretas.
 *
 *   php artisan starfit:diagnostico-bd
 *   php artisan starfit:diagnostico-bd --consultas=20
 */
class DiagnosticoBd extends Command
{
    protected $signature = 'starfit:diagnostico-bd {--consultas=10 : Consultas de prueba para medir el tiempo por consulta}';

    protected $description = 'Mide la latencia con la base de datos (Supabase) y revisa la configuración de rendimiento.';

    /** @var list<string> */
    private array $avisos = [];

    public function handle(): int
    {
        $config = config('database.connections.'.config('database.default'));

        if (($config['driver'] ?? null) !== 'pgsql') {
            $this->error('La conexión por defecto no es PostgreSQL.');

            return self::FAILURE;
        }

        $host = (string) $config['host'];
        $puerto = (int) $config['port'];
        $opciones = $config['options'] ?? [];
        $sinPreparadas = (bool) ($opciones[$this->atributoSinPreparadas()] ?? false);
        $persistente = (bool) ($opciones[PDO::ATTR_PERSISTENT] ?? false);

        $this->mostrarConfiguracion($host, $puerto, $config, $persistente, $sinPreparadas);

        $this->newLine();
        $this->line('<options=bold>1. Red</>');
        $ip = $this->medirDns($host);
        $rttTcp = $ip !== null ? $this->medirTcp($ip, $puerto) : null;

        $this->newLine();
        $this->line('<options=bold>2. Conexión completa (TCP + TLS + autenticación)</>');
        $msConexion = $this->medirConexionNueva($config);

        $this->newLine();
        $this->line('<options=bold>3. Consultas</>');
        $msConsulta = $this->medirConsultas((int) $this->option('consultas'));
        $msPreparada = $sinPreparadas ? $this->medirConPreparadas($config) : null;

        $this->newLine();
        $this->line('<options=bold>4. Sesión en la base</>');
        $this->revisarSesion();

        $this->newLine();
        $this->line('<options=bold>5. Entorno de PHP y Laravel</>');
        $this->revisarEntorno();

        $this->newLine();
        $this->line('<options=bold>Estimación</>');
        if ($msConsulta !== null) {
            $pagina = 8 * $msConsulta + ($persistente ? 0 : (float) $msConexion);
            $this->line(sprintf(
                '  Una página del panel hace entre 3 y 12 consultas: unos %s ms solo en esperar a la base (con 8 consultas%s).',
                number_format($pagina, 0, '.', ','),
                $persistente ? ' y la conexión ya abierta' : ' más abrir la conexión',
            ));

            if ($msPreparada !== null) {
                $this->line(sprintf(
                    '  Con sentencias preparadas cada consulta costaría %s ms (ahora %s ms).',
                    number_format($msPreparada, 0), number_format($msConsulta, 0),
                ));
            }
        }

        if ($rttTcp !== null && $rttTcp > 120 && ! str_contains($host, 'us-east-1')) {
            $this->aviso(sprintf(
                'La base está lejos: %d ms por viaje de ida y vuelta. Cada consulta paga al menos eso. '
                .'Un proyecto de Supabase en us-east-1 (Virginia) suele quedar más cerca de Ecuador.',
                (int) $rttTcp,
            ));
        }

        $this->newLine();
        if ($this->avisos === []) {
            $this->info('Todo en orden: no hay nada que corregir.');
        } else {
            $this->line('<options=bold>Recomendaciones</>');
            foreach ($this->avisos as $i => $aviso) {
                $this->line('  '.($i + 1).'. '.$aviso);
            }
        }

        return self::SUCCESS;
    }

    /** @param array<string, mixed> $config */
    private function mostrarConfiguracion(string $host, int $puerto, array $config, bool $persistente, bool $sinPreparadas): void
    {
        $modo = match (true) {
            str_contains($host, 'pooler.supabase.com') && $puerto === 6543 => 'pooler de Supabase, modo transacción',
            str_contains($host, 'pooler.supabase.com') => 'pooler de Supabase, modo sesión',
            str_ends_with($host, '.supabase.co') => 'conexión directa a Supabase (solo IPv6)',
            default => 'servidor propio',
        };

        $this->line('<options=bold>Configuración</>');
        $this->line("  Servidor: {$host}:{$puerto} ({$modo})");
        $this->line('  SSL: '.($config['sslmode'] ?? 'prefer'));
        $this->line('  Conexión persistente: '.($persistente ? 'sí' : 'no'));
        $this->line('  Sentencias preparadas en el servidor: '.($sinPreparadas ? 'no (1 viaje por consulta)' : 'sí (3 viajes por consulta)'));
        $this->line('  Laravel fija search_path y zona horaria al conectar: '.(($config['search_path'] ?? null) !== null ? 'sí' : 'no (los fija el rol)'));

        if (! $persistente) {
            $this->aviso('Activa DB_PERSISTENT=true: cada petición abre una conexión nueva con Supabase (TLS + autenticación).');
        }

        if (! $sinPreparadas) {
            $this->aviso('Activa DB_SIN_PREPARADAS=true: con sentencias preparadas cada consulta hace 3 viajes a la base'
                .($puerto === 6543 ? ' y el pooler en modo transacción no las admite.' : '.'));
        }

        if (str_ends_with($host, '.supabase.co')) {
            $this->aviso('La conexión directa (db.*.supabase.co) solo tiene IPv6. Si tu red no tiene IPv6, la conexión '
                .'se queda esperando hasta agotar el tiempo: usa el pooler (aws-…pooler.supabase.com, puerto 6543).');
        }
    }

    private function medirDns(string $host): ?string
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false || str_starts_with($host, '/')) {
            $this->line("  DNS: no aplica ({$host}).");

            return str_starts_with($host, '/') ? null : $host;
        }

        $inicio = hrtime(true);
        $ipv4 = gethostbynamel($host) ?: [];
        $msDns = (hrtime(true) - $inicio) / 1e6;
        $ipv6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        $this->line(sprintf('  DNS: %s ms → IPv4: %s · IPv6: %s',
            number_format($msDns, 0), $ipv4 === [] ? 'ninguna' : implode(', ', $ipv4),
            $ipv6 === [] ? 'ninguna' : implode(', ', $ipv6)));

        if ($msDns > 500) {
            $this->aviso("Resolver el nombre {$host} tarda ".(int) $msDns.' ms: revisa el DNS de tu red o de Fedora (systemd-resolved).');
        }

        if ($ipv4 === []) {
            $this->aviso("{$host} no tiene dirección IPv4: si tu red no tiene IPv6 no podrás conectar.");

            return null;
        }

        return $ipv4[0];
    }

    private function medirTcp(string $ip, int $puerto): ?float
    {
        $mejor = null;

        for ($i = 0; $i < 3; $i++) {
            $inicio = hrtime(true);
            $socket = @fsockopen($ip, $puerto, $errno, $error, 5);
            $ms = (hrtime(true) - $inicio) / 1e6;

            if ($socket === false) {
                $this->line("  TCP: no se pudo abrir {$ip}:{$puerto} ({$error}).");
                $this->aviso("No se puede abrir una conexión TCP con {$ip}:{$puerto}: revisa el firewall o la red.");

                return null;
            }

            fclose($socket);
            $mejor = $mejor === null ? $ms : min($mejor, $ms);
        }

        $this->line(sprintf('  TCP: %s ms por viaje de ida y vuelta (el mínimo de 3 intentos).', number_format((float) $mejor, 0)));

        return $mejor;
    }

    /** @param array<string, mixed> $config */
    private function medirConexionNueva(array $config): ?float
    {
        $config['options'][PDO::ATTR_PERSISTENT] = false;

        try {
            $inicio = hrtime(true);
            $conexion = DB::build($config);
            $conexion->getPdo();
            $ms = (hrtime(true) - $inicio) / 1e6;
            $conexion->disconnect();
        } catch (Throwable $e) {
            $this->line('  <fg=red>No se pudo conectar:</> '.$e->getMessage());
            $this->aviso('Revisa DB_HOST, DB_PORT, DB_USERNAME y DB_PASSWORD en el .env.');

            return null;
        }

        $this->line(sprintf('  Conexión nueva: %s ms (se paga en cada petición si la conexión no es persistente).', number_format($ms, 0)));

        if ($ms > 3000) {
            $this->aviso('Conectar tarda '.(int) $ms.' ms. Si tu equipo tiene Kerberos configurado, prueba PGGSSENCMODE=disable en el entorno.');
        }

        return $ms;
    }

    private function medirConsultas(int $veces): ?float
    {
        $veces = max(3, $veces);

        try {
            DB::select('SELECT 1');   // abre (o reutiliza) la conexión de la app
            $tiempos = [];

            for ($i = 0; $i < $veces; $i++) {
                $inicio = hrtime(true);
                DB::select('SELECT ?::int AS n', [$i]);
                $tiempos[] = (hrtime(true) - $inicio) / 1e6;
            }
        } catch (Throwable $e) {
            $this->line('  <fg=red>Error:</> '.$e->getMessage());

            return null;
        }

        sort($tiempos);
        $mediana = $tiempos[intdiv(count($tiempos), 2)];
        $this->line(sprintf('  Consulta simple: mediana %s ms · mínimo %s ms · máximo %s ms (%d consultas).',
            number_format($mediana, 0), number_format($tiempos[0], 0), number_format(end($tiempos), 0), $veces));

        return $mediana;
    }

    /** @param array<string, mixed> $config */
    private function medirConPreparadas(array $config): ?float
    {
        $config['options'][PDO::ATTR_PERSISTENT] = false;
        $config['options'][$this->atributoSinPreparadas()] = false;

        try {
            $conexion = DB::build($config);
            $conexion->select('SELECT 1');
            $tiempos = [];

            for ($i = 0; $i < 5; $i++) {
                $inicio = hrtime(true);
                $conexion->select('SELECT ?::int AS n', [$i]);
                $tiempos[] = (hrtime(true) - $inicio) / 1e6;
            }

            $conexion->disconnect();
        } catch (Throwable) {
            return null;   // con el pooler en modo transacción pueden fallar: no es un problema de la app
        }

        sort($tiempos);

        return $tiempos[2];
    }

    private function revisarSesion(): void
    {
        try {
            $fila = DB::selectOne("SELECT current_user AS usuario, current_setting('search_path') AS search_path,
                                          current_setting('TimeZone') AS zona, current_setting('server_version') AS version");
        } catch (Throwable $e) {
            $this->line('  <fg=red>Error:</> '.$e->getMessage());

            return;
        }

        $this->line("  Usuario: {$fila->usuario} · PostgreSQL {$fila->version}");
        $this->line("  search_path: {$fila->search_path} · Zona horaria: {$fila->zona}");

        if (! str_contains((string) $fila->search_path, 'starfit')) {
            $this->aviso("El search_path de «{$fila->usuario}» no incluye starfit. Ejecuta en Supabase: "
                ."ALTER ROLE {$fila->usuario} SET search_path = starfit, extensions;  (o pon DB_FIJAR_SESION=true en el .env)");
        }

        if ($fila->zona !== 'America/Guayaquil') {
            $this->aviso("La zona horaria de «{$fila->usuario}» es {$fila->zona}. Ejecuta en Supabase: "
                ."ALTER ROLE {$fila->usuario} SET timezone = 'America/Guayaquil';  (o pon DB_FIJAR_SESION=true en el .env)");
        }
    }

    private function revisarEntorno(): void
    {
        $opcache = function_exists('opcache_get_status') && (bool) ini_get('opcache.enable_cli');
        $this->line('  PHP '.PHP_VERSION.' · OPcache en el servidor de desarrollo (opcache.enable_cli): '.($opcache ? 'sí' : 'no'));
        $this->line('  Caché: '.config('cache.default').' · Sesiones: '.config('session.driver').' · Colas: '.config('queue.default'));
        $this->line('  Configuración en caché: '.(app()->configurationIsCached() ? 'sí' : 'no')
            .' · Rutas en caché: '.(app()->routesAreCached() ? 'sí' : 'no'));

        foreach (['cache.default' => 'CACHE_STORE', 'session.driver' => 'SESSION_DRIVER', 'queue.default' => 'QUEUE_CONNECTION'] as $clave => $variable) {
            if (config($clave) === 'database') {
                $this->aviso("{$variable}=database guarda en Supabase en cada petición: usa {$variable}="
                    .($variable === 'QUEUE_CONNECTION' ? 'sync' : 'file').'.');
            }
        }

        if (! $opcache) {
            $this->aviso('Con «php artisan serve», activa OPcache para no recompilar Laravel en cada petición: '
                .'en Fedora, opcache.enable_cli=1 en /etc/php.d/10-opcache.ini.');
        }

        if (is_file(public_path('hot'))) {
            $this->aviso('Existe public/hot: las páginas cargan CSS y JS desde el servidor de Vite. Si no está corriendo «npm run dev», '
                .'bórralo (rm public/hot) para usar los archivos compilados de public/build.');
        }

        if (config('app.debug') && app()->isProduction()) {
            $this->aviso('APP_DEBUG=true en producción: desactívalo.');
        }
    }

    private function atributoSinPreparadas(): int
    {
        return defined('Pdo\Pgsql::ATTR_DISABLE_PREPARES')
            ? constant('Pdo\Pgsql::ATTR_DISABLE_PREPARES')
            : PDO::PGSQL_ATTR_DISABLE_PREPARES;
    }

    private function aviso(string $texto): void
    {
        $this->avisos[] = $texto;
    }
}
