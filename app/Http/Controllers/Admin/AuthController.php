<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:190'],
        ]);

        // Las cuentas desactivadas no pueden iniciar sesión (mismo mensaje genérico, sin revelar el motivo).
        if (! Auth::validate($credentials + ['is_active' => true])) {
            AuditLog::record('login_failed', User::where('email', $credentials['email'])->first(), 'Intento de acceso fallido', null);

            return back()->withErrors(['email' => 'Las credenciales no son válidas.'])->onlyInput('email');
        }
        $user = User::where('email', $credentials['email'])->firstOrFail();

        // Con verificación en dos pasos activa, la sesión no se abre hasta comprobar el código.
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put(['2fa.user' => $user->id, '2fa.remember' => $request->boolean('remember'), '2fa.expires' => time() + 300]);

            return redirect()->route('admin.two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));

        return self::completeLogin($request);
    }

    public static function completeLogin(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        AuditLog::record('login', $request->user(), 'Inicio de sesión');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        AuditLog::record('logout', $request->user(), 'Cierre de sesión');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
