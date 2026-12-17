<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Configuración y comprobación de la verificación en dos pasos del personal. */
class TwoFactorController extends Controller
{
    /** Paso 2 del inicio de sesión: la contraseña ya se comprobó; falta el código. */
    public function challenge(Request $request): View|RedirectResponse
    {
        return $request->session()->has('2fa.user') ? view('admin.auth.two-factor-challenge') : redirect()->route('admin.login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = User::where('is_active', true)->find($request->session()->get('2fa.user'));
        if (! $user || $request->session()->get('2fa.expires', 0) < time()) {
            $request->session()->forget(['2fa.user', '2fa.remember', '2fa.expires']);

            return redirect()->route('admin.login')->withErrors(['email' => 'La verificación expiró. Inicia sesión de nuevo.']);
        }
        if (! $user->verifyTwoFactorCode($request->string('code'))) {
            AuditLog::record('2fa_failed', $user, 'Código de verificación incorrecto', $user->id);

            return back()->withErrors(['code' => 'El código no es válido.']);
        }

        $remember = (bool) $request->session()->pull('2fa.remember');
        $request->session()->forget(['2fa.user', '2fa.expires']);
        Auth::login($user, $remember);

        return AuthController::completeLogin($request);
    }

    public function setup(Request $request): View
    {
        $user = $request->user();
        $secret = $request->session()->get('2fa.setup_secret') ?? tap(Totp::generateSecret(), fn ($s) => $request->session()->put('2fa.setup_secret', $s));

        return view('admin.auth.two-factor-setup', [
            'secret' => $secret,
            'uri' => Totp::uri($secret, $user->email, config('security.two_factor.issuer')),
            'enabled' => $user->hasTwoFactorEnabled(),
            'required' => $user->requiresTwoFactor(),
            'recovery' => $request->session()->pull('2fa.recovery_plain'),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        // Una verificación ya activa no puede sustituirse con la sesión abierta: hay que desactivarla
        // (con contraseña) o pedir a un superadministrador que la restablezca.
        abort_if($request->user()->hasTwoFactorEnabled(), 409, 'La verificación en dos pasos ya está activa.');
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get('2fa.setup_secret');
        if (! $secret || ! ($step = Totp::verify($secret, $request->string('code')))) {
            return back()->withErrors(['code' => 'El código no coincide. Revisa la hora del teléfono e inténtalo de nuevo.']);
        }
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step])->save();
        $request->session()->forget('2fa.setup_secret');
        $request->session()->put('2fa.recovery_plain', $user->regenerateRecoveryCodes());
        // Cierra sesiones recordadas en otros dispositivos.
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        AuditLog::record('2fa_enabled', $user, 'Verificación en dos pasos activada');

        return redirect()->route('admin.two-factor.setup')->with('status', 'Verificación en dos pasos activada.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->requiresTwoFactor(), 403, 'Tu rol exige la verificación en dos pasos.');
        $request->validate(['password' => ['required', 'current_password']]);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        AuditLog::record('2fa_disabled', $user, 'Verificación en dos pasos desactivada');

        return redirect()->route('admin.two-factor.setup')->with('status', 'Verificación en dos pasos desactivada.');
    }
}
