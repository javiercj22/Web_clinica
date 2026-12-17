<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\LabExam;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Professional;
use App\Support\LabWorkflow;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Órdenes de laboratorio: listado con filtros y registro de nuevas órdenes. */
class LabOrderManager extends Component
{
    use AuthorizesModule, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $status = '';

    #[Url(as: 'prioridad')]
    public string $priority = '';

    #[Url(as: 'desde')]
    public string $from = '';

    #[Url(as: 'hasta')]
    public string $to = '';

    public bool $showForm = false;

    public ?int $patientId = null;

    public string $patientSearch = '';

    public array $exams = [];

    public string $examSearch = '';

    public string $professionalId = '';

    public string $orderPriority = 'normal';

    public string $notes = '';

    #[\Livewire\Attributes\Locked]
    public ?int $encounterId = null;

    protected function moduleKey(): string
    {
        return 'ordenes';
    }

    public function mount(): void
    {
        if ($id = request()->integer('paciente')) {
            $this->openForm($id);
            // Solicitud desde una atención propia del médico: queda vinculada a ella.
            $enc = request()->integer('atencion');
            if ($enc && \App\Models\MedicalEncounter::whereKey($enc)->where('patient_id', $id)->where('professional_id', auth()->user()->professional_id ?? 0)->exists()) {
                $this->encounterId = $enc;
            }
        }
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'priority', 'from', 'to'])) {
            $this->resetPage();
        }
    }

    public function openForm(?int $patientId = null): void
    {
        abort_unless(auth()->user()->hasPermission('ordenes', 'create'), 403);
        $this->reset('exams', 'examSearch', 'notes', 'patientSearch', 'professionalId');
        $this->orderPriority = 'normal';
        $this->patientId = $patientId && Patient::where('status', 'active')->whereKey($patientId)->exists() ? $patientId : null;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function selectPatient(int $id): void
    {
        $this->patientId = Patient::where('status', 'active')->findOrFail($id)->id;
    }

    public function save()
    {
        $user = auth()->user();
        abort_unless($user->hasPermission('ordenes', 'create'), 403);
        $this->validate([
            'patientId' => ['required', 'exists:patients,id'],
            'exams' => ['required', 'array', 'min:1', 'max:40'],
            'exams.*' => ['integer', Rule::exists('lab_exams', 'id')->where('is_active', true)],
            'professionalId' => ['nullable', 'exists:professionals,id'],
            'orderPriority' => ['required', Rule::in(array_keys(LabOrder::PRIORITIES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['exams.required' => 'Selecciona al menos un examen.'], ['patientId' => 'paciente', 'exams' => 'exámenes', 'notes' => 'observaciones']);

        $order = LabWorkflow::createOrder($user, Patient::findOrFail($this->patientId), array_map('intval', $this->exams),
            $this->professionalId !== '' ? (int) $this->professionalId : null, $this->encounterId, $this->orderPriority, trim($this->notes));

        return $this->redirectRoute('admin.lab.orders.show', $order);
    }

    public function render()
    {
        $user = auth()->user();
        $orders = LabOrder::visibleTo($user)->with(['patient:id,first_name,last_name,record_number', 'professional:id,name'])->withCount('items')
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', '%'.trim($this->search).'%')->orWhereHas('patient', fn ($p) => $p->search($this->search))))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->priority, fn ($q) => $q->where('priority', $this->priority))
            ->when($this->from, fn ($q) => $q->whereDate('requested_at', '>=', $this->from))
            ->when($this->to, fn ($q) => $q->whereDate('requested_at', '<=', $this->to))
            ->latest('requested_at')->paginate(15);

        return view('livewire.admin.lab-order-manager', [
            'orders' => $orders,
            'canCreate' => $user->hasPermission('ordenes', 'create'),
            'patient' => $this->patientId ? Patient::find($this->patientId) : null,
            'patientMatches' => $this->showForm && ! $this->patientId && mb_strlen(trim($this->patientSearch)) >= 2 ? Patient::search($this->patientSearch)->where('status', 'active')->take(6)->get() : collect(),
            'catalog' => $this->showForm ? LabExam::where('is_active', true)
                ->when(trim($this->examSearch) !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.trim($this->examSearch).'%')->orWhere('code', 'like', '%'.trim($this->examSearch).'%')))
                ->orderBy('category')->orderBy('name')->get()->groupBy('category') : collect(),
            'selectedExams' => $this->exams ? LabExam::whereIn('id', $this->exams)->get() : collect(),
            'professionals' => Professional::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'isDoctor' => $user->role === 'medico',
        ]);
    }
}
