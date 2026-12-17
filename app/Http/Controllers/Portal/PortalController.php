<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\Patient;
use App\Models\PatientAccount;
use App\Models\PatientDocument;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Portal privado del paciente. Toda consulta se filtra en el servidor por el paciente en sesión
 * (el titular o un representado con verificación vigente, comprobado por EnsurePortalSession).
 * Sólo se muestran informes VALIDADOS y PUBLICADOS.
 */
class PortalController extends Controller
{
    private function account(): PatientAccount
    {
        return Auth::guard('patient')->user();
    }

    private function subject(Request $request): Patient
    {
        $id = (int) $request->session()->get('portal.subject');
        abort_unless(in_array($id, $this->account()->accessiblePatientIds(), true), 403);

        return Patient::findOrFail($id);
    }

    private function shared(Request $request): array
    {
        $account = $this->account();

        return [
            'account' => $account,
            'patient' => $this->subject($request),
            'people' => Patient::whereIn('id', $account->accessiblePatientIds())->orderByRaw('id = ? desc', [$account->patient_id])->get(['id', 'first_name', 'last_name']),
            'unread' => $account->unreadNotifications()->count(),
        ];
    }

    /** Exámenes del paciente con su estado público (sin exponer estados internos del laboratorio). */
    public static function publicStatus(string $status): array
    {
        return match ($status) {
            'published' => ['Disponible', 'available'],
            'cancelled' => ['Cancelado', 'cancelled'],
            'registered' => ['Pendiente de muestra', 'pending'],
            default => ['En procesamiento', 'processing'],
        };
    }

    public function switchSubject(Request $request): RedirectResponse
    {
        $id = $request->integer('patient');
        abort_unless(in_array($id, $this->account()->accessiblePatientIds(), true), 403);
        $request->session()->put('portal.subject', $id);

        return back();
    }

    public function dashboard(Request $request): View
    {
        $data = $this->shared($request);
        $p = $data['patient'];
        $today = CarbonImmutable::now(Availability::TZ)->toDateString();

        return view('portal.dashboard', $data + [
            'upcoming' => AppointmentRequest::where('patient_id', $p->id)->whereIn('status', ['pending', 'confirmed', 'rescheduled'])->whereDate('preferred_date', '>=', $today)
                ->with(['specialty:id,name', 'professional:id,name'])->orderBy('preferred_date')->orderBy('preferred_time')->take(3)->get(),
            'inProgress' => LabOrderItem::whereHas('order', fn ($q) => $q->where('patient_id', $p->id))->whereNotIn('status', ['published', 'cancelled'])->count(),
            'available' => LabOrderItem::whereHas('order', fn ($q) => $q->where('patient_id', $p->id))->where('status', 'published')->with(['exam:id,name', 'order:id,code'])->latest('published_at')->take(4)->get(),
            'notifications' => $data['account']->notifications()->take(4)->get(),
        ]);
    }

    public function appointments(Request $request): View
    {
        $data = $this->shared($request);

        return view('portal.appointments', $data + [
            'appointments' => AppointmentRequest::where('patient_id', $data['patient']->id)->with(['specialty:id,name', 'professional:id,name'])
                ->orderByDesc('preferred_date')->orderByDesc('preferred_time')->paginate(15),
        ]);
    }

    public function results(Request $request): View
    {
        $data = $this->shared($request);

        return view('portal.results', $data + [
            'orders' => LabOrder::where('patient_id', $data['patient']->id)->with(['items.exam:id,code,name,preparation', 'items.currentDocument'])
                ->latest('requested_at')->paginate(10),
        ]);
    }

    public function documents(Request $request): View
    {
        $data = $this->shared($request);

        return view('portal.documents', $data + [
            'documents' => PatientDocument::where('patient_id', $data['patient']->id)->where('visible_to_patient', true)->latest()->get(),
        ]);
    }

    public function notifications(Request $request): View
    {
        $data = $this->shared($request);
        $list = $data['account']->notifications()->paginate(20);
        $data['account']->unreadNotifications()->update(['read_at' => now()]);

        return view('portal.notifications', $data + ['list' => $list]);
    }

    public function profile(Request $request): View
    {
        return view('portal.profile', $this->shared($request));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $account = $this->account();
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', AuthController::passwordRule()],
        ], [], ['current_password' => 'contraseña actual', 'password' => 'contraseña nueva']);
        if (! Hash::check($request->current_password, (string) $account->password)) {
            return back()->withErrors(['current_password' => 'La contraseña actual no es correcta.']);
        }
        $account->forceFill(['password' => $request->password, 'remember_token' => Str::random(60)])->save();
        $request->session()->put('portal.pw', hash('sha256', (string) $account->password));   // sólo esta sesión sigue activa
        AuditLog::recordPortal('updated', $account, 'Cambio de contraseña', $account->id, $account->patient_id);

        return back()->with('status', 'Contraseña actualizada. Se cerraron las sesiones en otros dispositivos.');
    }

    /** Cierra las sesiones de otros dispositivos (vuelve a cifrar la contraseña con nueva sal). */
    public function logoutOthers(Request $request): RedirectResponse
    {
        $account = $this->account();
        $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check($request->password, (string) $account->password)) {
            return back()->withErrors(['password' => 'La contraseña no es correcta.']);
        }
        $account->forceFill(['password' => $request->password, 'remember_token' => Str::random(60)])->save();
        $request->session()->put('portal.pw', hash('sha256', (string) $account->password));
        AuditLog::recordPortal('updated', $account, 'Cierre de sesiones en otros dispositivos', $account->id, $account->patient_id);

        return back()->with('status', 'Se cerraron las sesiones abiertas en otros dispositivos.');
    }

    /** Cambio de correo: sólo se aplica cuando se confirma desde el nuevo correo (verificación del canal). */
    public function requestEmailChange(Request $request): RedirectResponse
    {
        $account = $this->account();
        $request->validate([
            'email' => ['required', 'email', 'max:160', 'unique:patient_accounts,email'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'correo nuevo']);
        if (! Hash::check($request->password, (string) $account->password)) {
            return back()->withErrors(['password' => 'La contraseña no es correcta.']);
        }
        $email = Str::lower($request->email);
        $account->update(['pending_email' => $email]);
        Mail::to($email)->queue(new \App\Mail\NoticeMail(
            subjectLine: 'Confirma tu nuevo correo del portal',
            heading: 'Confirma tu correo',
            lines: ['Solicitaste usar este correo para tu portal del paciente. El enlace vence en 60 minutos.'],
            actionText: 'Confirmar correo',
            actionUrl: URL::temporarySignedRoute('portal.email.verify', now()->addMinutes(60), ['account' => $account->id, 'hash' => sha1($email)]),
            footnote: 'Si no lo solicitaste, ignora este mensaje.',
        ));

        return back()->with('status', 'Te enviamos un enlace de confirmación al nuevo correo.');
    }

    public function verifyEmail(Request $request, int $account, string $hash): RedirectResponse
    {
        $acc = $this->account();
        abort_unless($acc->id === $account && $acc->pending_email && hash_equals(sha1($acc->pending_email), $hash), 403);
        $old = $acc->email;
        $acc->forceFill(['email' => $acc->pending_email, 'pending_email' => null, 'email_verified_at' => now()])->save();
        AuditLog::recordPortal('updated', $acc, 'Correo del portal actualizado', $acc->id, $acc->patient_id);
        Mail::to($old)->queue(new \App\Mail\NoticeMail(subjectLine: 'El correo de tu portal cambió', heading: 'Correo actualizado',
            lines: ['El correo de acceso a tu portal del paciente se cambió. Si no fuiste tú, comunícate con el centro de inmediato.']));

        return redirect()->route('portal.profile')->with('status', 'Correo confirmado y actualizado.');
    }
}
