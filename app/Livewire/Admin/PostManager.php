<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\Post;
use App\Support\HtmlSanitizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Blog — módulo FUNCIONAL: editor con HTML saneado y flujo borrador → publicado. */
class PostManager extends Component
{
    use AuthorizesModule, ManagesRecords, WithFileUploads, WithPagination;

    protected function moduleKey(): string
    {
        return 'blog';
    }

    public const FILTERS = ['' => 'Todos', 'published' => 'Publicados', 'scheduled' => 'Programados', 'draft' => 'Borradores'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $filter = '';

    protected function model(): string
    {
        return Post::class;
    }

    protected function imageAttribute(): ?string
    {
        return 'image';
    }

    protected function imageFolder(): string
    {
        return 'posts';
    }

    protected function fields(): array
    {
        return ['title', 'category', 'excerpt', 'body', 'reading_minutes', 'published_at'];
    }

    protected function defaults(): array
    {
        return ['title' => '', 'category' => '', 'excerpt' => '', 'body' => '', 'reading_minutes' => 4, 'published_at' => '', 'image' => null, 'publish' => false];
    }

    protected function fromRecord(Model $record): array
    {
        return $record->only(['title', 'category', 'excerpt', 'body', 'reading_minutes', 'image'])
            + ['published_at' => $record->published_at?->format('Y-m-d'), 'publish' => $record->published_at !== null];
    }

    protected function rules(): array
    {
        return [
            'form.title' => ['required', 'string', 'min:6', 'max:160'],
            'form.category' => ['required', 'string', 'max:60'],
            'form.excerpt' => ['required', 'string', 'min:20', 'max:300'],
            'form.body' => ['required', 'string', 'min:50', 'max:60000'],
            'form.reading_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'form.publish' => ['boolean'],
            'form.published_at' => ['nullable', 'required_if:form.publish,true', 'date'],
            'photo' => $this->imageRule(),
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.title' => 'título', 'form.category' => 'categoría', 'form.excerpt' => 'extracto', 'form.body' => 'contenido', 'form.reading_minutes' => 'minutos de lectura', 'form.published_at' => 'fecha de publicación', 'photo' => 'imagen'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        $data['body'] = HtmlSanitizer::clean($data['body']);
        $data['published_at'] = ($this->form['publish'] ?? false) && filled($data['published_at'] ?? null)
            ? $this->publishMoment($data['published_at'], $record)
            : null;

        if (! $record) {
            $data['slug'] = $this->uniqueSlug($data['title']);
            $data['is_demo'] = false;
            $data['image'] ??= 'images/demo/consulta.jpg';
        }

        return $data;
    }

    /** Hoy = publicar ahora; otra fecha = medianoche de ese día. Conserva la hora original si no cambió el día. */
    private function publishMoment(string $date, ?Model $record): Carbon
    {
        if ($record?->published_at && $record->published_at->toDateString() === $date) {
            return $record->published_at;
        }

        return $date === now()->toDateString() ? now() : Carbon::parse($date)->startOfDay();
    }

    public function updatedFormPublish($value): void
    {
        if ($value && blank($this->form['published_at'])) {
            $this->form['published_at'] = now()->toDateString();
        }
    }

    private function uniqueSlug(string $title): string
    {
        $slug = $base = Str::slug($title) ?: 'articulo';
        for ($i = 2; Post::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    public function render()
    {
        return view('livewire.admin.post-manager', [
            'items' => Post::query()
                ->when($this->search, fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
                ->when($this->filter === 'published', fn ($q) => $q->where('published_at', '<=', now()))
                ->when($this->filter === 'scheduled', fn ($q) => $q->where('published_at', '>', now()))
                ->when($this->filter === 'draft', fn ($q) => $q->whereNull('published_at'))
                ->orderByRaw('published_at is null desc')->latest('published_at')->paginate(10),
            'categories' => Post::query()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }
}
