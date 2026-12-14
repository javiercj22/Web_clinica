<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\Promotion;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Promociones y campañas — módulo FUNCIONAL: publicación, vigencia y retiro. */
class PromotionManager extends Component
{
    use AuthorizesModule, ManagesRecords, WithFileUploads, WithPagination;

    protected function moduleKey(): string
    {
        return 'promociones';
    }

    public const FILTERS = ['' => 'Todas', 'current' => 'Vigentes', 'scheduled' => 'Programadas', 'expired' => 'Vencidas', 'withdrawn' => 'Retiradas'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $filter = '';

    protected function model(): string
    {
        return Promotion::class;
    }

    protected function imageAttribute(): ?string
    {
        return 'image';
    }

    protected function imageFolder(): string
    {
        return 'promotions';
    }

    protected function fields(): array
    {
        return ['specialty_id', 'title', 'summary', 'price', 'starts_at', 'ends_at', 'is_active'];
    }

    protected function defaults(): array
    {
        return ['specialty_id' => '', 'title' => '', 'summary' => '', 'price' => '', 'starts_at' => now()->toDateString(), 'ends_at' => '', 'is_active' => true, 'image' => null];
    }

    protected function rules(): array
    {
        return [
            'form.specialty_id' => ['nullable', 'exists:specialties,id'],
            'form.title' => ['required', 'string', 'min:4', 'max:120'],
            'form.summary' => ['required', 'string', 'min:10', 'max:280'],
            'form.price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'form.starts_at' => ['nullable', 'date'],
            'form.ends_at' => ['nullable', 'date', 'after_or_equal:form.starts_at'],
            'form.is_active' => ['boolean'],
            'photo' => $this->imageRule(),
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.title' => 'título', 'form.summary' => 'resumen', 'form.price' => 'precio', 'form.starts_at' => 'inicio', 'form.ends_at' => 'fin', 'photo' => 'imagen'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        foreach (['specialty_id', 'price', 'starts_at', 'ends_at'] as $k) {
            $data[$k] = filled($data[$k] ?? null) ? $data[$k] : null;
        }
        if (! $record) {
            $data['is_demo'] = false;
            $data['image'] ??= 'images/demo/consulta.jpg';
        }

        return $data;
    }

    public static function stateOf(Promotion $p): string
    {
        $today = now()->startOfDay();

        return match (true) {
            ! $p->is_active => 'withdrawn',
            $p->ends_at && $p->ends_at->lt($today) => 'expired',
            $p->starts_at && $p->starts_at->gt($today) => 'scheduled',
            default => 'current',
        };
    }

    public function render()
    {
        $today = now()->toDateString();

        return view('livewire.admin.promotion-manager', [
            'items' => Promotion::with('specialty:id,name')
                ->when($this->search, fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
                ->when($this->filter === 'current', fn ($q) => $q->current())
                ->when($this->filter === 'scheduled', fn ($q) => $q->where('is_active', true)->whereDate('starts_at', '>', $today))
                ->when($this->filter === 'expired', fn ($q) => $q->where('is_active', true)->whereDate('ends_at', '<', $today))
                ->when($this->filter === 'withdrawn', fn ($q) => $q->where('is_active', false))
                ->latest('id')->paginate(10),
            'specialties' => ['' => 'General (sin especialidad)'] + Specialty::orderBy('name')->pluck('name', 'id')->all(),
            'states' => [
                'current' => ['Vigente', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300'],
                'scheduled' => ['Programada', 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300'],
                'expired' => ['Vencida', 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300'],
                'withdrawn' => ['Retirada', 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'],
            ],
        ]);
    }
}
