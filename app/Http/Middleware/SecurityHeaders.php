<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cabeceras de seguridad básicas para todas las respuestas web. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // CSP: sólo recursos propios, más el mapa incrustado de Google. Livewire y Alpine requieren
        // 'unsafe-inline' y 'unsafe-eval' en scripts; el resto de directivas sigue limitando el daño de una inyección.
        // Con el servidor de desarrollo de Vite (archivo public/hot) se omite para no bloquear la recarga en caliente.
        if (! file_exists(public_path('hot')) && ! $h->has('Content-Security-Policy')) {
            $h->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src 'self'",
                'frame-src https://www.google.com',
                "frame-ancestors 'self'",
                "form-action 'self'",
                "base-uri 'self'",
                "object-src 'none'",
            ]));
        }
        if ($request->is('admin*', 'portal*', 'livewire/*') || $request->hasHeader('X-Livewire')) {
            $h->set('Referrer-Policy', 'no-referrer');
            $h->set('X-Robots-Tag', 'noindex, nofollow');
            $h->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
