<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Rules\EcuadorianId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pacientes — registro administrativo (datos personales y de contacto). Los antecedentes y la información
 * clínica se gestionan desde el historial clínico, sólo para médicos con relación asistencial.
 */
class PatientManager extends Component
{
    use AuthorizesModule, WithPagination;
    use ManagesRecords {
        save as protected saveRecord;
        edit as protected editRecord;
        create as protected createRecord;
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $filter = 'active';

    /** Posibles duplicados detectados antes de guardar. */
    public array $duplicates = [];

    public bool $confirmNotDuplicate = false;

    protected function moduleKey(): string
    {
        return 'pacientes';
    }

    protected function model(): string
    {
        return Patient::class;
    }

    protected function fields(): array
    {
        return ['id_type', 'id_number', 'first_name', 'last_name', 'birth_date', 'sex', 'email', 'phone', 'address', 'city', 'emergency_name', 'emergency_phone', 'status', 'admin_notes'];
    }

    protected function defaults(): array
    {
        return ['id_type' => 'cedula', 'id_number' => '', 'first_name' => '', 'last_name' => '', 'birth_date' => '', 'sex' => '', 'email' => '', 'phone' => '',
            'address' => '', 'city' => '', 'emergency_name' => '', 'emergency_phone' => '', 'status' => 'active', 'admin_notes' => '', 'identity_verified' => false];
    }

    protected function fromRecord(Model $record): array
    {
        return collect($record->only(array_keys($this->defaults())))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : ($v ?? ''))->all()
            + ['identity_verified' => $record->identity_verified_at !== null];
    }

    protected function rules(): array
    {
        $idRules = ['required', 'string', 'max:20',
            Rule::unique('patients', 'id_number')->where('id_type', $this->form['id_type'] ?? 'cedula')->ignore($this->editingId)];
        if (($this->form['id_type'] ?? null) === 'cedula') {
            $idRules[] = new EcuadorianId;
        } else {
            $idRules[] = 'regex:/^[A-Za-z0-9-]{4,20}$/';
        }

        return [
            'form.id_type' => ['required', Rule::in(array_keys(Patient::ID_TYPES))],
            'form.id_number' => $idRules,
            'form.first_name' => ['required', 'string', 'min:2', 'max:80'],
            'form.last_name' => ['required', 'string', 'min:2', 'max:80'],
            'form.birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'form.sex' => ['required', Rule::in(array_keys(Patient::SEXES))],
            'form.email' => ['nullable', 'email', 'max:160'],
            'form.phone' => ['nullable', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'form.address' => ['nullable', 'string', 'max:200'],
            'form.city' => ['nullable', 'string', 'max:80'],
            'form.emergency_name' => ['nullable', 'string', 'max:120'],
            'form.emergency_phone' => ['nullable', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'form.status' => ['required', Rule::in(array_keys(Patient::STATUSES))],
            'form.admin_notes' => ['nullable', 'string', 'max:1000'],
            'form.identity_verified' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return ['form.id_number.unique' => 'Ya existe un paciente con este documento.', 'form.id_number.regex' => 'Usa sólo letras, números o guiones (4 a 20).'];
    }

    protected function validationAttributes(): array
    {
        return ['form.id_number' => 'número de documento', 'form.first_name' => 'nombres', 'form.last_name' => 'apellidos', 'form.birth_date' => 'fecha de nacimiento',
            'form.sex' => 'sexo', 'form.email' => 'correo', 'form.phone' => 'teléfono', 'form.emergency_phone' => 'teléfono de emergencia'];
    }

    protected function describe(Model $record): string
    {
        return $record->record_number;   // sin nombres en la bitácora
    }

    protected function prepare(array $data, ?Model $record): array
    {
        $data = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);
        $verified = (bool) ($this->form['identity_verified'] ?? false);
        if ($verified && ! $record?->identity_verified_at) {
            $data['identity_verified_at'] = now();
            $data['identity_verified_by'] = auth()->id();
        } elseif (! $verified) {
            $data['identity_verified_at'] = null;
            $data['identity_verified_by'] = null;
        }
        if (! $record) {
            $data['created_by'] = auth()->id();
        }

        return $data;
    }

    public function create(): void
    {
        abort_unless(auth()->user()->hasPermission('pacientes', 'create'), 403);
        $this->reset('duplicates', 'confirmNotDuplicate');
        $this->createRecord();
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()->hasPermission('pacientes', 'update'), 403);
        $this->reset('duplicates', 'confirmNotDuplicate');
        $this->editRecord($id);
    }

    public function save(): void
    {
        abort_unless(auth()->user()->hasPermission('pacientes', $this->editingId ? 'update' : 'create'), 403);
        $this->validate();

        // Prevención de duplicados: se advierte y se exige confirmación expresa.
        $dupes = Patient::possibleDuplicates($this->form, $this->editingId);
        if ($dupes->isNotEmpty() && ! $this->confirmNotDuplicate) {
            $this->duplicates = $dupes->map(fn ($p) => ['id' => $p->id, 'record' => $p->record_number, 'name' => $p->fullName(), 'birth' => $p->birth_date->format('d/m/Y'), 'doc' => $p->maskedId()])->all();

            return;
        }
        if ($dupes->isNotEmpty()) {
            AuditLog::record('duplicate_override', null, 'Registro confirmado pese a posibles duplicados: '.$dupes->pluck('record_number')->implode(', '));
        }
        $this->saveRecord();
        $this->reset('duplicates', 'confirmNotDuplicate');
    }

    public function toggle(int $id, string $field): void
    {
        abort(400);
    }

    /** Sólo se elimina un paciente registrado por error y sin ninguna actividad asociada. */
    public function delete(): void
    {
        abort_unless(auth()->user()->hasPermission('pacientes', 'delete'), 403);
        $p = Patient::withCount(['appointments', 'encounters', 'labOrders', 'documents'])->find($this->confirmingDelete);
        $this->confirmingDelete = null;
        if (! $p) {
            return;
        }
        if ($p->appointments_count + $p->encounters_count + $p->lab_orders_count + $p->documents_count > 0) {
            $this->dispatch('toast', message: 'No se puede eliminar: tiene citas, atenciones u otros registros. Márcalo como inactivo.');

            return;
        }
        AuditLog::record('deleted', $p, $p->record_number);
        $p->delete();
        $this->dispatch('toast', message: 'Paciente eliminado.');
    }

    public function render()
    {
        return view('livewire.admin.patient-manager', [
            'items' => Patient::search($this->search)
                ->when($this->filter, fn ($q) => $q->where('status', $this->filter))
                ->withCount(['appointments'])
                ->orderBy('search_name')->paginate(15),
            'can' => fn (string $a) => auth()->user()->hasPermission('pacientes', $a),
        ]);
    }
}
