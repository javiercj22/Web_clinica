<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Portal del paciente: la cuenta debe seguir activa y la sesión debe corresponder a la contraseña vigente
 * (al cambiarla o al «cerrar sesión en otros dispositivos», las demás sesiones quedan invalidadas).
 */
class EnsurePortalSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = Auth::guard('patient')->user();
        if (! $account || ! $account->isUsable() || ! hash_equals((string) $request->session()->get('portal.pw'), hash('sha256', (string) $account->password))) {
            Auth::guard('patient')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')->withErrors(['email' => 'Tu sesión terminó. Ingresa de nuevo.']);
        }
        // Paciente en consulta: el propio o un representado con verificación vigente.
        $subject = (int) $request->session()->get('portal.subject', $account->patient_id);
        if (! in_array($subject, $account->accessiblePatientIds(), true)) {
            $request->session()->put('portal.subject', $account->patient_id);
        }

        return $next($request);
    }
}
