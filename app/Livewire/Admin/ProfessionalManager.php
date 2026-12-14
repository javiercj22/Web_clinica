<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\Professional;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Profesionales — módulo FUNCIONAL: perfil, especialidad, fotografía y publicación. */
class ProfessionalManager extends Component
{
    use AuthorizesModule, ManagesRecords, WithFileUploads, WithPagination;

    protected function moduleKey(): string
    {
        return 'profesionales';
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'especialidad')]
    public string $filter = '';

    protected function model(): string
    {
        return Professional::class;
    }

    protected function imageAttribute(): ?string
    {
        return 'photo';
    }

    protected function imageFolder(): string
    {
        return 'professionals';
    }

    protected function fields(): array
    {
        return ['specialty_id', 'name', 'title', 'bio', 'is_active'];
    }

    protected function defaults(): array
    {
        return ['specialty_id' => '', 'name' => '', 'title' => '', 'bio' => '', 'is_active' => true, 'photo' => null];
    }

    protected function rules(): array
    {
        return [
            'form.specialty_id' => ['required', 'exists:specialties,id'],
            'form.name' => ['required', 'string', 'min:3', 'max:120'],
            'form.title' => ['nullable', 'string', 'max:160'],
            'form.bio' => ['nullable', 'string', 'max:1500'],
            'form.is_active' => ['boolean'],
            'photo' => $this->imageRule(),
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.specialty_id' => 'especialidad', 'form.name' => 'nombre', 'form.title' => 'título profesional', 'form.bio' => 'reseña', 'photo' => 'fotografía'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        if (! $record) {
            $data['is_demo'] = false;
            $data['sort'] = (Professional::max('sort') ?? 0) + 1;
            $data['photo'] ??= 'images/demo/estetoscopio.jpg';
        }

        return $data;
    }

    public function render()
    {
        return view('livewire.admin.professional-manager', [
            'items' => Professional::with('specialty:id,name')->withCount('appointments')
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('title', 'like', '%'.$this->search.'%')))
                ->when($this->filter, fn ($q) => $q->where('specialty_id', $this->filter))
                ->orderBy('sort')->paginate(10),
            'specialties' => Specialty::orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
