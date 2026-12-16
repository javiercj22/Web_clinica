<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\Specialty;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Gestión de especialidades — módulo FUNCIONAL (persistencia real).
 * Sirve como patrón de referencia para los demás módulos CRUD de la Etapa 6.
 */
class SpecialtyManager extends Component
{
    /** Iconos disponibles para especialidades (incluidos en el paquete de iconos del sitio). */
    public const ICONS = ['stethoscope', 'baby', 'siren', 'flask-conical', 'smile', 'smile-plus', 'venus', 'brain', 'bone', 'house-plus', 'droplets', 'pill', 'hand-heart', 'heart-pulse', 'sparkles', 'syringe', 'eye', 'ear', 'microscope', 'activity'];

    use AuthorizesModule, WithFileUploads, WithPagination;

    protected function moduleKey(): string
    {
        return 'especialidades';
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $category = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $confirmingDelete = null;

    public array $form = [];

    public $photo = null;

    public function mount(): void
    {
        $this->resetForm();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'category'])) {
            $this->resetPage();
        }
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'min:3', 'max:80', Rule::unique('specialties', 'name')->ignore($this->editingId)],
            'form.category' => ['required', Rule::in(array_keys(Specialty::CATEGORIES))],
            'form.icon' => ['required', Rule::in(self::ICONS)],
            'form.summary' => ['required', 'string', 'min:10', 'max:280'],
            'form.description' => ['nullable', 'string', 'max:3000'],
            'form.is_featured' => ['boolean'],
            'form.is_active' => ['boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.name' => 'nombre', 'form.category' => 'categoría', 'form.icon' => 'icono', 'form.summary' => 'resumen', 'form.description' => 'descripción', 'photo' => 'imagen'];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $s = Specialty::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $s->id;
        $this->photo = null;
        $this->form = $s->only(['name', 'category', 'icon', 'summary', 'description', 'is_featured', 'is_active', 'image']);
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate()['form'];
        unset($data['image']);

        if ($this->photo) {
            $data['image'] = \App\Support\ImageOptimizer::store($this->photo, 'specialties');
        }

        if ($this->editingId) {
            Specialty::findOrFail($this->editingId)->update($data);
            $msg = 'Especialidad actualizada.';
        } else {
            $data['slug'] = $this->uniqueSlug($data['name']);
            $data['sort'] = (Specialty::max('sort') ?? 0) + 1;
            $data['is_demo'] = false;
            $data['image'] ??= 'images/demo/estetoscopio.jpg';
            Specialty::create($data);
            $msg = 'Especialidad creada.';
        }

        $this->showForm = false;
        $this->dispatch('toast', message: $msg);
    }

    public function toggle(int $id, string $field): void
    {
        abort_unless(in_array($field, ['is_active', 'is_featured']), 400);
        $s = Specialty::findOrFail($id);
        $s->update([$field => ! $s->{$field}]);
        $this->dispatch('toast', message: 'Cambio guardado.');
    }

    public function delete(): void
    {
        if ($this->confirmingDelete) {
            Specialty::whereKey($this->confirmingDelete)->delete();
            $this->confirmingDelete = null;
            $this->dispatch('toast', message: 'Especialidad eliminada.');
        }
    }

    private function uniqueSlug(string $name): string
    {
        $slug = $base = Str::slug($name);
        for ($i = 2; Specialty::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->photo = null;
        $this->form = ['name' => '', 'category' => 'medicina', 'icon' => 'stethoscope', 'summary' => '', 'description' => '', 'is_featured' => false, 'is_active' => true, 'image' => null];
    }

    public function render()
    {
        $items = Specialty::query()
            ->withCount('professionals')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->orderBy('sort')
            ->paginate(8);

        return view('livewire.admin.specialty-manager', [
            'items' => $items,
            'categories' => Specialty::CATEGORIES,
            'icons' => self::ICONS,
        ]);
    }
}
