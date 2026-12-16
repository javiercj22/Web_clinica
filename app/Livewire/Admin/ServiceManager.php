<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Servicios por especialidad — módulo FUNCIONAL. Se ofrecen en el asistente de citas. */
class ServiceManager extends Component
{
    use AuthorizesModule, ManagesRecords, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'especialidad')]
    public string $filter = '';

    protected function moduleKey(): string
    {
        return 'servicios';
    }

    protected function model(): string
    {
        return Service::class;
    }

    protected function fields(): array
    {
        return ['specialty_id', 'name', 'description', 'duration_minutes', 'price', 'is_active'];
    }

    protected function defaults(): array
    {
        return ['specialty_id' => $this->filter ?: '', 'name' => '', 'description' => '', 'duration_minutes' => 30, 'price' => '', 'is_active' => true];
    }

    protected function rules(): array
    {
        return [
            'form.specialty_id' => ['required', 'exists:specialties,id'],
            'form.name' => ['required', 'string', 'min:3', 'max:120'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.duration_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'form.price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.specialty_id' => 'especialidad', 'form.name' => 'nombre', 'form.duration_minutes' => 'duración', 'form.price' => 'precio'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        $data['price'] = filled($data['price'] ?? null) ? $data['price'] : null;
        if (! $record) {
            $data['sort'] = (Service::where('specialty_id', $data['specialty_id'])->max('sort') ?? 0) + 1;
        }

        return $data;
    }

    public function render()
    {
        return view('livewire.admin.service-manager', [
            'items' => Service::with('specialty:id,name')
                ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->when($this->filter, fn ($q) => $q->where('specialty_id', $this->filter))
                ->orderBy('specialty_id')->orderBy('sort')->paginate(15),
            'specialties' => Specialty::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
