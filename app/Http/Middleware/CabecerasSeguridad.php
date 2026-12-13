<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas web (RNF de seguridad):
 * evitan que el sistema se incruste en otro sitio, que el navegador adivine tipos de archivo
 * y que la dirección completa se envíe a otros sitios. HSTS solo se envía por HTTPS.
 *
 * Content-Security-Policy: las vistas no tienen JavaScript ni CSS en línea (todo sale de
 * resources/js y resources/css compilados por Vite), así que el navegador solo ejecuta
 * scripts del propio dominio. Las imágenes pueden venir de Cloudinary.
 * Con APP_DEBUG=true la política se envía en modo «solo informe» para no bloquear la
 * página de errores de Laravel, que sí usa scripts en línea.
 */
final class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $cabecera = config('app.debug') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
        $response->headers->set($cabecera, $this->politica());

        // Precarga al pasar el mouse (Chrome y Edge): las reglas están en /reglas-precarga.json (ver routes/web.php).
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Speculation-Rules', '"'.route('reglas-precarga', [], false).'"');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function politica(): string
    {
        // Con «npm run dev» los assets vienen del servidor de Vite (otro puerto) y por WebSocket.
        $vite = '';
        if (Vite::isRunningHot()) {
            $origen = rtrim((string) file_get_contents(Vite::hotFile()));
            $ws = preg_replace('#^http#', 'ws', $origen);
            $vite = " {$origen} {$ws}";
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'{$vite}",
            "style-src 'self'{$vite}",
            "img-src 'self' data: https://res.cloudinary.com",
            "font-src 'self'{$vite}",
            "connect-src 'self'{$vite}",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }
}
