<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PatientAccount;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Acceso al portal del paciente. Nunca se permite entrar sólo con la cédula, la fecha de nacimiento o un
 * código de cita: la cuenta se activa con el enlace del correo verificado + documento + fecha de nacimiento,
 * y después se ingresa con correo y contraseña. Todos los intentos se limitan y registran.
 */
class AuthController extends Controller
{
    public static function passwordRule(): PasswordRule
    {
        return PasswordRule::min(10)->letters()->numbers();
    }

    public function showLogin(): View
    {
        return view('portal.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:160'], 'password' => ['required', 'string', 'max:190']]);
        $key = 'portal-login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Demasiados intentos. Espera '.ceil(RateLimiter::availableIn($key) / 60).' minuto(s).']);
        }

        $account = PatientAccount::where('email', Str::lower($data['email']))->first();
        $ok = $account && $account->isUsable() && Hash::check($data['password'], (string) $account->password);
        if (! $ok) {
            RateLimiter::hit($key, 900);
            if ($account) {
                AuditLog::recordPortal('portal_login_failed', $account, 'Intento fallido', $account->id, $account->patient_id);
            }

            return back()->withErrors(['email' => 'El correo o la contraseña no son correctos.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        Auth::guard('patient')->login($account, $request->boolean('remember'));
        self::startSession($request, $account);
        AuditLog::recordPortal('portal_login', $account, 'Ingreso al portal', $account->id, $account->patient_id);

        // La URL «pretendida» se comparte con el panel: sólo se respeta si es del portal.
        $intended = (string) $request->session()->pull('url.intended', '');

        return redirect(str_starts_with($intended, url('/portal')) ? $intended : route('portal.dashboard'));
    }

    public static function startSession(Request $request, PatientAccount $account): void
    {
        $request->session()->regenerate();
        $request->session()->put(['portal.pw' => hash('sha256', (string) $account->password), 'portal.subject' => $account->patient_id]);
        $account->forceFill(['last_login_at' => now()])->save();
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('patient')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->with('status', 'Cerraste sesión de forma segura.');
    }

    // ---- Activación por invitación ----

    private function invitation(string $token): ?PatientAccount
    {
        $account = PatientAccount::where('activation_token_hash', hash('sha256', $token))->first();

        return $account && $account->activation_expires_at?->isFuture() && $account->activation_attempts < 5 && $account->is_active ? $account : null;
    }

    public function showActivation(string $token): View
    {
        return view('portal.auth.activate', ['token' => $token, 'valid' => (bool) $this->invitation($token)]);
    }

    public function activate(Request $request, string $token): RedirectResponse
    {
        $account = $this->invitation($token);
        if (! $account) {
            return back()->withErrors(['id_number' => 'La invitación no es válida o ya venció. Solicita una nueva en el centro.']);
        }
        $data = $request->validate([
            'id_number' => ['required', 'string', 'max:20'],
            'birth_date' => ['required', 'date_format:Y-m-d'],
            'password' => ['required', 'confirmed', self::passwordRule()],
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Debes aceptar el aviso de privacidad.'], ['id_number' => 'número de documento', 'birth_date' => 'fecha de nacimiento']);

        $patient = $account->patient;
        $matches = hash_equals(strtoupper(preg_replace('/\s+/', '', $data['id_number'])), (string) $patient->id_number)
            && $patient->birth_date->toDateString() === $data['birth_date'];
        if (! $matches) {
            $account->increment('activation_attempts');
            if ($account->activation_attempts >= 5) {
                $account->update(['activation_token_hash' => null, 'activation_expires_at' => null]);
            }
            AuditLog::recordPortal('portal_login_failed', $account, 'Activación: datos de identidad incorrectos', $account->id, $account->patient_id);

            return back()->withErrors(['id_number' => 'Los datos no coinciden con los registrados en el centro.'])->onlyInput('id_number');
        }

        // El enlace llegó al correo registrado: queda verificado.
        $account->forceFill([
            'password' => $data['password'], 'activated_at' => now(), 'email_verified_at' => now(),
            'activation_token_hash' => null, 'activation_expires_at' => null, 'activation_attempts' => 0,
        ])->save();
        Auth::guard('patient')->login($account);
        self::startSession($request, $account);
        AuditLog::recordPortal('portal_activated', $account, 'Cuenta activada', $account->id, $account->patient_id);

        return redirect()->route('portal.dashboard')->with('status', 'Tu cuenta quedó activada. ¡Bienvenido a tu portal!');
    }

    // ---- Recuperación de contraseña ----

    public function showForgot(): View
    {
        return view('portal.auth.forgot');
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:160']]);
        $account = PatientAccount::where('email', Str::lower($request->email))->first();
        if ($account?->isUsable()) {
            Password::broker('patients')->sendResetLink(['email' => $account->email]);
        }

        // Respuesta idéntica exista o no la cuenta (no revela qué correos están registrados).
        return back()->with('status', 'Si el correo corresponde a una cuenta activa, recibirás un enlace para restablecer la contraseña.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('portal.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate(['token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', self::passwordRule()]]);
        $status = Password::broker('patients')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (PatientAccount $account, string $password) {
                $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                AuditLog::recordPortal('updated', $account, 'Contraseña restablecida', $account->id, $account->patient_id);
                event(new PasswordReset($account));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('portal.login')->with('status', 'Contraseña actualizada. Ya puedes ingresar.')
            : back()->withErrors(['email' => 'El enlace no es válido o venció. Solicita uno nuevo.']);
    }
}
