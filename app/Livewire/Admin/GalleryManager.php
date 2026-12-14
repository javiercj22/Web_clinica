<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\GalleryImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Galería de instalaciones — módulo FUNCIONAL: carga, edición, orden, visibilidad y eliminación. */
class GalleryManager extends Component
{
    use AuthorizesModule, ManagesRecords, WithFileUploads;

    protected function moduleKey(): string
    {
        return 'galeria';
    }

    #[Url(as: 'area')]
    public string $filter = '';

    public string $search = '';

    public function resetPage(): void {}

    protected function model(): string
    {
        return GalleryImage::class;
    }

    protected function imageAttribute(): ?string
    {
        return 'image';
    }

    protected function imageFolder(): string
    {
        return 'gallery';
    }

    protected function fields(): array
    {
        return ['title', 'area', 'is_active'];
    }

    protected function defaults(): array
    {
        return ['title' => '', 'area' => '', 'is_active' => true, 'image' => null];
    }

    protected function rules(): array
    {
        return [
            'form.title' => ['required', 'string', 'min:3', 'max:120'],
            'form.area' => ['required', 'string', 'max:60'],
            'form.is_active' => ['boolean'],
            // Obligatoria al crear; opcional al editar.
            'photo' => $this->editingId ? $this->imageRule() : array_merge(['required'], array_slice($this->imageRule(), 1)),
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.title' => 'descripción', 'form.area' => 'área', 'photo' => 'fotografía'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        if (! $record) {
            $data['is_demo'] = false;
            $data['sort'] = (GalleryImage::max('sort') ?? -1) + 1;
        }

        return $data;
    }

    public function move(int $id, int $direction): void
    {
        $img = GalleryImage::findOrFail($id);
        $neighbor = GalleryImage::where('sort', $direction < 0 ? '<' : '>', $img->sort)
            ->orderBy('sort', $direction < 0 ? 'desc' : 'asc')->first();
        if ($neighbor) {
            DB::transaction(function () use ($img, $neighbor) {
                [$a, $b] = [$img->sort, $neighbor->sort];
                $img->update(['sort' => $b]);
                $neighbor->update(['sort' => $a]);
            });
        }
    }

    public function render()
    {
        $areas = GalleryImage::query()->distinct()->orderBy('area')->pluck('area');

        return view('livewire.admin.gallery-manager', [
            'items' => GalleryImage::query()->when($this->filter, fn ($q) => $q->where('area', $this->filter))->orderBy('sort')->orderBy('id')->get(),
            'areas' => $areas,
            'total' => GalleryImage::count(),
            'visible' => GalleryImage::where('is_active', true)->count(),
        ]);
    }
}
