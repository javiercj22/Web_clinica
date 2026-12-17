<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\LabExam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Catálogo de exámenes de laboratorio. */
class LabExamManager extends Component
{
    use AuthorizesModule, WithPagination;
    use ManagesRecords {
        save as protected saveRecord;
        create as protected createRecord;
        edit as protected editRecord;
        toggle as protected toggleRecord;
        delete as protected deleteRecord;
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'categoria')]
    public string $filter = '';

    protected function moduleKey(): string
    {
        return 'examenes';
    }

    protected function model(): string
    {
        return LabExam::class;
    }

    protected function fields(): array
    {
        return ['code', 'name', 'category', 'description', 'sample_type', 'preparation', 'turnaround_hours', 'price', 'is_active'];
    }

    protected function defaults(): array
    {
        return ['code' => '', 'name' => '', 'category' => 'hematologia', 'description' => '', 'sample_type' => 'sangre_total', 'preparation' => '', 'turnaround_hours' => 24, 'price' => '', 'is_active' => true];
    }

    protected function rules(): array
    {
        return [
            'form.code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('lab_exams', 'code')->ignore($this->editingId)],
            'form.name' => ['required', 'string', 'min:3', 'max:160'],
            'form.category' => ['required', Rule::in(array_keys(LabExam::CATEGORIES))],
            'form.description' => ['nullable', 'string', 'max:1000'],
            'form.sample_type' => ['required', Rule::in(array_keys(LabExam::SAMPLE_TYPES))],
            'form.preparation' => ['nullable', 'string', 'max:1000'],
            'form.turnaround_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'form.price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return ['form.code.regex' => 'Usa mayúsculas, números o guiones (p. ej. HEM-001).'];
    }

    protected function validationAttributes(): array
    {
        return ['form.code' => 'código', 'form.name' => 'nombre', 'form.turnaround_hours' => 'tiempo de entrega', 'form.price' => 'precio'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        $data['code'] = strtoupper(trim($data['code']));
        $data['price'] = filled($data['price'] ?? null) ? $data['price'] : null;

        return $data;
    }

    private function can(string $action): void
    {
        abort_unless(auth()->user()->hasPermission('examenes', $action), 403);
    }

    public function create(): void
    {
        $this->can('create');
        $this->createRecord();
    }

    public function edit(int $id): void
    {
        $this->can('update');
        $this->editRecord($id);
    }

    public function save(): void
    {
        $this->can($this->editingId ? 'update' : 'create');
        $this->saveRecord();
    }

    public function toggle(int $id, string $field): void
    {
        $this->can('update');
        $this->toggleRecord($id, $field);
    }

    /** Un examen usado en órdenes no se elimina: se desactiva. */
    public function delete(): void
    {
        $this->can('delete');
        if ($this->confirmingDelete && \App\Models\LabOrderItem::where('lab_exam_id', $this->confirmingDelete)->exists()) {
            $this->confirmingDelete = null;
            $this->dispatch('toast', message: 'El examen ya se usó en órdenes: desactívalo en lugar de eliminarlo.');

            return;
        }
        $this->deleteRecord();
    }

    public function render()
    {
        return view('livewire.admin.lab-exam-manager', [
            'items' => LabExam::query()
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('code', 'like', '%'.$this->search.'%')))
                ->when($this->filter, fn ($q) => $q->where('category', $this->filter))
                ->orderBy('category')->orderBy('name')->paginate(20),
            'canEdit' => auth()->user()->hasPermission('examenes', 'update'),
            'canCreate' => auth()->user()->hasPermission('examenes', 'create'),
            'canDelete' => auth()->user()->hasPermission('examenes', 'delete'),
        ]);
    }
}
