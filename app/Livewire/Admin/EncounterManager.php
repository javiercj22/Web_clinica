<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AppointmentRequest;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Atenciones médicas del profesional: agenda del día, borradores y atenciones registradas. */
class EncounterManager extends Component
{
    use AuthorizesModule, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $status = '';

    public bool $picking = false;

    public string $patientSearch = '';

    protected function moduleKey(): string
    {
        return 'atenciones';
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $user = auth()->user();
        $pro = $user->professional_id ?? 0;
        $today = CarbonImmutable::now(Availability::TZ)->toDateString();

        $encounters = MedicalEncounter::with(['patient:id,first_name,last_name,record_number', 'specialty:id,name'])
            ->where('professional_id', $pro)
            // Los borradores sólo los ve quien los redactó.
            ->where(fn ($q) => $q->where('status', 'closed')->orWhere('author_id', $user->id))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when(trim($this->search) !== '', fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($this->search)))
            ->latest('attended_at')->paginate(15);

        return view('livewire.admin.encounter-manager', [
            'encounters' => $encounters,
            'agenda' => AppointmentRequest::visibleTo($user)->with('patient:id,first_name,last_name,record_number')
                ->whereDate('preferred_date', $today)->whereIn('status', ['pending', 'confirmed', 'rescheduled', 'attended'])
                ->orderBy('preferred_time')->get(),
            'drafts' => MedicalEncounter::where('author_id', $user->id)->where('status', 'draft')->count(),
            'matches' => $this->picking && mb_strlen(trim($this->patientSearch)) >= 2 ? Patient::search($this->patientSearch)->where('status', 'active')->take(8)->get() : collect(),
            'linked' => (bool) $user->professional_id,
        ]);
    }
}
