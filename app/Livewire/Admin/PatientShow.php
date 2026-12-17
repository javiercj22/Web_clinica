<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Support\ClinicalAccess;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Ficha del paciente: datos administrativos, citas, laboratorio, documentos, historial clínico y actividad.
 * Cada pestaña comprueba su propio permiso en el servidor; la información clínica sólo se muestra
 * a quien tiene relación asistencial (ver ClinicalAccess).
 */
class PatientShow extends Component
{
    use AuthorizesModule;

    #[Locked]
    public int $patientId;

    #[Url(as: 'pestana')]
    public string $tab = 'resumen';

    protected function moduleKey(): string
    {
        return 'pacientes';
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

    public function render()
    {
        $patient = Patient::findOrFail($this->patientId);
        $tabs = $this->tabs($patient);
        if (! isset($tabs[$this->tab])) {
            $this->tab = 'resumen';
        }

        return view('livewire.admin.patient-show', [
            'p' => $patient,
            'tabs' => $tabs,
            'appointments' => $this->tab === 'citas' ? $patient->appointments()->visibleTo(auth()->user())->with(['specialty:id,name', 'professional:id,name'])->get() : collect(),
            'activity' => $this->tab === 'actividad' ? $patient->activity()->with('user:id,name')->take(60)->get() : collect(),
        ]);
    }
}
