<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Comportamiento común de los módulos CRUD del panel: formulario lateral, edición,
 * eliminación con confirmación, interruptores y carga de imágenes al disco público.
 * La clase que lo usa define: model(), defaults(), rules(), fields() y render().
 */
trait ManagesRecords
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public ?int $confirmingDelete = null;

    public array $form = [];

    public $photo = null;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function defaults(): array;

    /** Campos del modelo que el formulario puede escribir. */
    abstract protected function fields(): array;

    /** Atributo de imagen del modelo (null si no tiene). */
    protected function imageAttribute(): ?string
    {
        return null;
    }

    protected function imageFolder(): string
    {
        return Str::kebab(class_basename($this->model()));
    }

    /** Ajustes antes de guardar (slug, orden, saneado…). */
    protected function prepare(array $data, ?Model $record): array
    {
        return $data;
    }

    /** Texto breve para la bitácora (título o nombre del registro). */
    protected function describe(Model $record): string
    {
        return (string) ($record->title ?? $record->name ?? $record->question ?? '#'.$record->getKey());
    }

    protected function toggleable(): array
    {
        return ['is_active'];
    }

    public function mountManagesRecords(): void
    {
        $this->form = $this->defaults();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'filter'])) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->photo = null;
        $this->form = $this->defaults();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $record = $this->model()::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $record->id;
        $this->photo = null;
        $this->form = array_merge($this->defaults(), $this->fromRecord($record));
        $this->showForm = true;
    }

    protected function fromRecord(Model $record): array
    {
        $keys = array_keys($this->defaults());

        return collect($record->only($keys))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)->all();
    }

    public function save(): void
    {
        $validated = $this->validate();
        $data = array_intersect_key($validated['form'] ?? [], array_flip($this->fields()));
        $record = $this->editingId ? $this->model()::findOrFail($this->editingId) : null;

        if (($attr = $this->imageAttribute()) && $this->photo) {
            $data[$attr] = \App\Support\ImageOptimizer::store($this->photo, $this->imageFolder());
            $this->deleteStoredImage($record?->{$attr});
        }

        $data = $this->prepare($data, $record);

        if ($record) {
            $record->update($data);
            AuditLog::record('updated', $record, $this->describe($record));
            $msg = 'Cambios guardados.';
        } else {
            $record = $this->model()::create($data);
            AuditLog::record('created', $record, $this->describe($record));
            $msg = 'Registro creado.';
        }

        $this->showForm = false;
        $this->photo = null;
        $this->dispatch('toast', message: $msg);
    }

    public function toggle(int $id, string $field): void
    {
        abort_unless(in_array($field, $this->toggleable(), true), 400);
        $record = $this->model()::findOrFail($id);
        $record->update([$field => ! $record->{$field}]);
        AuditLog::record('toggled', $record, $this->describe($record)." · {$field}=".($record->{$field} ? 'sí' : 'no'));
        $this->dispatch('toast', message: 'Cambio guardado.');
    }

    public function delete(): void
    {
        if (! $this->confirmingDelete) {
            return;
        }
        $record = $this->model()::find($this->confirmingDelete);
        if ($record) {
            if ($attr = $this->imageAttribute()) {
                $this->deleteStoredImage($record->{$attr});
            }
            $record->delete();
            AuditLog::record('deleted', $record, $this->describe($record));
        }
        $this->confirmingDelete = null;
        $this->dispatch('toast', message: 'Registro eliminado.');
    }

    /** Sólo borra archivos subidos desde el panel (bajo storage/<carpeta>/), nunca imágenes de ejemplo. */
    private function deleteStoredImage(?string $path): void
    {
        $prefix = 'storage/'.$this->imageFolder().'/';
        if ($path && str_starts_with($path, $prefix) && ! str_contains($path, '..')) {
            Storage::disk('public')->delete(substr($path, strlen('storage/')));
        }
    }

    protected function imageRule(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'];
    }
}
