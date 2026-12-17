<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Models\PatientDocument;
use App\Support\ClinicalAccess;
use App\Support\DocumentStore;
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
        AuditLog::record('document_uploaded', $d, $d->title);
        $this->reset('upload', 'doc');
        $this->dispatch('toast', message: 'Documento guardado de forma privada.');
    }

    public function toggleDocumentVisibility(int $id): void
    {
        $p = $this->authorizeClinical();
        abort_unless(auth()->user()->hasPermission('atenciones', 'update'), 403);
        $d = PatientDocument::where('patient_id', $p->id)->findOrFail($id);
        $d->update(['visible_to_patient' => ! $d->visible_to_patient]);
        AuditLog::record('toggled', $d, $d->title.' · visible en portal='.($d->visible_to_patient ? 'sí' : 'no'));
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
            'labOrders' => $this->tab === 'laboratorio' ? \App\Models\LabOrder::visibleTo($user)->where('patient_id', $patient->id)
                ->with(['professional:id,name', 'items.exam:id,code,name', 'items.currentDocument'])->latest('requested_at')->get() : collect(),
            'canResults' => ClinicalAccess::canViewResults($user, $patient),
            'canOrder' => $user->hasPermission('ordenes', 'create') && ($user->role !== 'medico' || ClinicalAccess::hasCareRelationship($user, $patient)),
            'canStart' => ClinicalAccess::canStartEncounter($user, $patient),
            'canWrite' => $user->hasPermission('atenciones', 'update'),
        ]);
    }
}
