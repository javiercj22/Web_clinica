<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Mail\NoticeMail;
use App\Models\AuditLog;
use App\Models\LabOrder;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Models\PatientAccount;
use App\Models\PatientDocument;
use App\Models\PatientGuardian;
use App\Support\ClinicalAccess;
use App\Support\DocumentStore;
use App\Support\PatientNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Ficha del paciente: datos administrativos, citas, historial clínico, laboratorio, portal y actividad.
 * Cada pestaña y cada acción comprueban su propio permiso en el servidor; la información clínica sólo
 * se muestra a quien tiene relación asistencial (ver ClinicalAccess). Cada acceso clínico queda registrado.
 */
class PatientShow extends Component
{
    use AuthorizesModule, WithFileUploads;

    #[Locked]
    public int $patientId;

    #[Url(as: 'pestana')]
    public string $tab = 'resumen';

    public array $background = [];

    public bool $editingBackground = false;

    public $upload = null;

    public array $doc = ['title' => '', 'category' => 'informe', 'visible_to_patient' => false];

    protected function moduleKey(): string
    {
        return 'pacientes';
    }

    public function mount(): void
    {
        if ($this->tab === 'clinico') {
            $this->logClinicalAccess();
        }
    }

    public function updatedTab(): void
    {
        if ($this->tab === 'clinico') {
            $this->logClinicalAccess();
        }
    }

    private function patient(): Patient
    {
        return Patient::findOrFail($this->patientId);
    }

    private function authorizeClinical(): Patient
    {
        $p = $this->patient();
        abort_unless(ClinicalAccess::canViewClinical(auth()->user(), $p), 403);

        return $p;
    }

    private function logClinicalAccess(): void
    {
        $p = $this->patient();
        if (ClinicalAccess::canViewClinical(auth()->user(), $p)) {
            AuditLog::record('viewed', $p, 'Historial clínico '.$p->record_number);
        }
    }

    public function tabs(Patient $patient): array
    {
        $u = auth()->user();

        return array_filter([
            'resumen' => ['Resumen', 'id-card'],
            'citas' => $u->hasPermission('citas', 'view') ? ['Citas', 'calendar-check'] : null,
            'clinico' => ClinicalAccess::canViewClinical($u, $patient) ? ['Historial clínico', 'file-heart'] : null,
            'laboratorio' => $u->hasPermission('ordenes', 'view') || ClinicalAccess::canViewResults($u, $patient) ? ['Laboratorio', 'flask-conical'] : null,
            'portal' => $u->hasPermission('pacientes', 'invite') ? ['Portal y representantes', 'key-round'] : null,
            'actividad' => $u->isAdmin() ? ['Actividad', 'history'] : null,
        ]);
    }

    // ---- Antecedentes médicos (cifrados) ----

    public function editBackground(): void
    {
        $p = $this->authorizeClinical();
        abort_unless(auth()->user()->hasPermission('atenciones', 'update'), 403);
        $this->background = array_merge(array_fill_keys(array_keys(Patient::BACKGROUND), ''), (array) $p->medical_background);
        $this->editingBackground = true;
    }

    public function saveBackground(): void
    {
        $p = $this->authorizeClinical();
        abort_unless(auth()->user()->hasPermission('atenciones', 'update'), 403);
        $this->validate(collect(Patient::BACKGROUND)->mapWithKeys(fn ($l, $k) => ["background.$k" => ['nullable', 'string', 'max:2000']])->all());
        $p->update(['medical_background' => array_filter(array_map(fn ($v) => filled($v) ? trim($v) : null, array_intersect_key($this->background, Patient::BACKGROUND)))]);
        AuditLog::record('updated', $p, 'Antecedentes '.$p->record_number);
        $this->editingBackground = false;
        $this->dispatch('toast', message: 'Antecedentes actualizados.');
    }

    // ---- Documentos clínicos (almacenamiento privado) ----

    public function uploadDocument(): void
    {
        $p = $this->authorizeClinical();
        abort_unless(auth()->user()->hasPermission('atenciones', 'update'), 403);
        $this->validate([
            'upload' => DocumentStore::rules(imagesAllowed: true),
            'doc.title' => ['required', 'string', 'min:3', 'max:160'],
            'doc.category' => ['required', Rule::in(array_keys(PatientDocument::CATEGORIES))],
            'doc.visible_to_patient' => ['boolean'],
        ], [], ['upload' => 'archivo', 'doc.title' => 'título']);

        $stored = DocumentStore::store($this->upload, 'patients/'.$p->id, DocumentStore::PDF_OR_IMAGE, 'upload');
        $d = PatientDocument::create($stored + [
            'patient_id' => $p->id, 'title' => trim($this->doc['title']), 'category' => $this->doc['category'],
            'visible_to_patient' => (bool) $this->doc['visible_to_patient'], 'uploaded_by' => auth()->id(),
        ]);
        AuditLog::record('document_uploaded', $d, 'Documento #'.$d->id);
        if ($d->visible_to_patient) {
            PatientNotifier::documentShared($p);
        }
        $this->reset('upload', 'doc');
        $this->dispatch('toast', message: 'Documento guardado de forma privada.');
    }

    public function toggleDocumentVisibility(int $id): void
    {
        $p = $this->authorizeClinical();
        abort_unless(auth()->user()->hasPermission('atenciones', 'update'), 403);
        $d = PatientDocument::where('patient_id', $p->id)->findOrFail($id);
        $d->update(['visible_to_patient' => ! $d->visible_to_patient]);
        AuditLog::record('toggled', $d, 'Documento #'.$d->id.' · visible en portal='.($d->visible_to_patient ? 'sí' : 'no'));
        if ($d->visible_to_patient) {
            PatientNotifier::documentShared($p);
        }
    }

    // ---- Portal del paciente (invitación) y representación legal ----

    public string $guardianSearch = '';

    public array $guardian = ['patient_id' => null, 'relationship' => 'madre', 'evidence' => ''];

    public string $noticeText = '';

    public function sendNotice(): void
    {
        $p = $this->authorizeInvite();
        $this->validate(['noticeText' => ['required', 'string', 'min:5', 'max:500']]);
        $key = 'patient-notice:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('noticeText', 'Espera un minuto antes de enviar más avisos.');

            return;
        }
        RateLimiter::hit($key, 60);
        if (! PatientNotifier::administrative($p, 'Aviso del centro', trim($this->noticeText))) {
            $this->addError('noticeText', 'No se pudo encolar el aviso. Comprueba que haya una cuenta activa.');

            return;
        }
        AuditLog::record('portal:notice', $p, 'Aviso administrativo encolado');
        $this->reset('noticeText');
        $this->dispatch('toast', message: 'Aviso encolado para el portal.');
    }

    private function authorizeInvite(): Patient
    {
        abort_unless(auth()->user()->hasPermission('pacientes', 'invite'), 403);

        return $this->patient();
    }

    /**
     * Envía (o reenvía) la invitación al portal. Requisitos: identidad verificada en persona y correo registrado.
     * El enlace vence en 48 horas y sólo sirve junto con el documento y la fecha de nacimiento del paciente.
     */
    public function invitePortal(): void
    {
        $p = $this->authorizeInvite();
        if (! $p->identity_verified_at || ! $p->email || $p->status !== 'active') {
            $this->dispatch('toast', message: 'Para invitar al portal, el paciente debe estar activo, con identidad verificada y correo registrado.');

            return;
        }
        if (PatientAccount::where('email', $p->email)->where('patient_id', '!=', $p->id)->exists()) {
            $this->dispatch('toast', message: 'Ese correo ya está en uso por otra cuenta del portal.');

            return;
        }
        $token = Str::random(64);
        $account = PatientAccount::firstOrNew(['patient_id' => $p->id]);
        if ($account->activated_at) {
            $this->dispatch('toast', message: 'El paciente ya tiene su cuenta activa.');

            return;
        }
        $account->fill(['email' => $p->email, 'activation_token_hash' => hash('sha256', $token), 'activation_expires_at' => now()->addHours(48),
            'activation_attempts' => 0, 'invited_by' => auth()->id(), 'is_active' => true])->save();
        Mail::to($p->email)->queue(new NoticeMail(
            subjectLine: 'Activa tu portal del paciente',
            heading: 'Hola, '.preg_replace('/[^\p{L}\'-]/u', '', strtok($p->first_name, ' ')).'. Tu portal está listo',
            lines: ['El centro habilitó tu acceso al portal del paciente, donde podrás consultar tus citas y descargar tus resultados.', 'Para activarlo necesitarás tu número de documento y tu fecha de nacimiento. El enlace vence en 48 horas.'],
            actionText: 'Activar mi cuenta',
            actionUrl: route('portal.activate', $token),
            footnote: 'Si no solicitaste este acceso, ignora este mensaje y comunícate con el centro.',
        ));
        AuditLog::record('portal_invited', $p, 'Invitación al portal '.$p->record_number);
        $this->dispatch('toast', message: 'Invitación enviada al correo registrado (vence en 48 horas).');
    }

    public function togglePortal(): void
    {
        $p = $this->authorizeInvite();
        $account = PatientAccount::where('patient_id', $p->id)->firstOrFail();
        $account->forceFill(['is_active' => ! $account->is_active, 'remember_token' => Str::random(60)])->save();
        AuditLog::record('toggled', $p, 'Portal '.($account->is_active ? 'habilitado' : 'suspendido').' '.$p->record_number);
    }

    /** Registra una representación legal verificada con documentos (p. ej. partida de nacimiento, sentencia de tutela). */
    public function addGuardian(): void
    {
        $p = $this->authorizeInvite();
        $this->validate([
            'guardian.patient_id' => ['required', 'integer', 'exists:patients,id', 'not_in:'.$p->id],
            'guardian.relationship' => ['required', 'in:'.implode(',', array_keys(PatientGuardian::RELATIONSHIPS))],
            'guardian.evidence' => ['required', 'string', 'min:5', 'max:200'],
        ], [], ['guardian.patient_id' => 'representante', 'guardian.evidence' => 'documento de respaldo']);
        $g = PatientGuardian::updateOrCreate(
            ['guardian_patient_id' => (int) $this->guardian['patient_id'], 'ward_patient_id' => $p->id],
            ['relationship' => $this->guardian['relationship'], 'evidence' => trim($this->guardian['evidence']), 'verified_at' => now(), 'verified_by' => auth()->id(), 'revoked_at' => null]
        );
        AuditLog::record('created', $p, 'Representante verificado para '.$p->record_number);
        $this->reset('guardian', 'guardianSearch');
        $this->dispatch('toast', message: 'Representación registrada.');
    }

    public function revokeGuardian(int $id): void
    {
        $p = $this->authorizeInvite();
        PatientGuardian::where('ward_patient_id', $p->id)->findOrFail($id)->update(['revoked_at' => now()]);
        AuditLog::record('updated', $p, 'Representación revocada para '.$p->record_number);
    }

    public function render()
    {
        $user = auth()->user();
        $patient = $this->patient();
        $tabs = $this->tabs($patient);
        if (! isset($tabs[$this->tab])) {
            $this->tab = 'resumen';
        }
        $clinical = $this->tab === 'clinico';

        return view('livewire.admin.patient-show', [
            'p' => $patient,
            'tabs' => $tabs,
            'appointments' => $this->tab === 'citas' ? $patient->appointments()->visibleTo($user)->with(['specialty:id,name', 'professional:id,name'])->get() : collect(),
            'activity' => $this->tab === 'actividad' ? $patient->activity()->with('user:id,name')->take(60)->get() : collect(),
            'encounters' => $clinical ? MedicalEncounter::where('patient_id', $patient->id)
                ->where(fn ($q) => $q->where('status', 'closed')->orWhere('author_id', $user->id))
                ->with(['professional:id,name', 'specialty:id,name'])->latest('attended_at')->get() : collect(),
            'documents' => $clinical ? $patient->documents()->with('uploader:id,name')->get() : collect(),
            'labOrders' => $this->tab === 'laboratorio' ? LabOrder::visibleTo($user)->where('patient_id', $patient->id)
                ->with(['professional:id,name', 'items.exam:id,code,name', 'items.currentDocument'])->latest('requested_at')->get() : collect(),
            'canResults' => ClinicalAccess::canViewResults($user, $patient),
            'canOrder' => $user->hasPermission('ordenes', 'create') && ($user->role !== 'medico' || ClinicalAccess::hasCareRelationship($user, $patient)),
            'canStart' => ClinicalAccess::canStartEncounter($user, $patient),
            'portalAccount' => $this->tab === 'portal' ? PatientAccount::where('patient_id', $patient->id)->first() : null,
            'guardians' => $this->tab === 'portal' ? PatientGuardian::where('ward_patient_id', $patient->id)->with('guardian')->latest()->get() : collect(),
            'wards' => $this->tab === 'portal' ? PatientGuardian::where('guardian_patient_id', $patient->id)->whereNull('revoked_at')->with('ward')->get() : collect(),
            'guardianMatches' => $this->tab === 'portal' && mb_strlen(trim($this->guardianSearch)) >= 2 ? Patient::search($this->guardianSearch)->whereKeyNot($patient->id)->take(5)->get() : collect(),
            'canWrite' => $user->hasPermission('atenciones', 'update'),
        ]);
    }
}
