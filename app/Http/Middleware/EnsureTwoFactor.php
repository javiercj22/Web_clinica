<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Perfiles privilegiados: deben configurar la verificación en dos pasos antes de usar el panel.
 * (La comprobación del código se hace al iniciar sesión, antes de autenticar la cuenta.)
 */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->requiresTwoFactor() && ! $user->hasTwoFactorEnabled()
            && ! $request->routeIs('admin.two-factor.*', 'admin.logout')) {
            abort_if($request->expectsJson() || $request->hasHeader('X-Livewire'), 403, 'Configura la verificación en dos pasos.');

            return redirect()->route('admin.two-factor.setup');
        }

        return $next($request);
    }
}
