<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Preguntas frecuentes — módulo FUNCIONAL con orden editable. */
class FaqManager extends Component
{
    use AuthorizesModule, ManagesRecords, WithPagination;

    protected function moduleKey(): string
    {
        return 'preguntas';
    }

    #[Url(as: 'q')]
    public string $search = '';

    protected function model(): string
    {
        return Faq::class;
    }

    protected function fields(): array
    {
        return ['question', 'answer', 'is_active'];
    }

    protected function defaults(): array
    {
        return ['question' => '', 'answer' => '', 'is_active' => true];
    }

    protected function rules(): array
    {
        return [
            'form.question' => ['required', 'string', 'min:8', 'max:255'],
            'form.answer' => ['required', 'string', 'min:10', 'max:2000'],
            'form.is_active' => ['boolean'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.question' => 'pregunta', 'form.answer' => 'respuesta'];
    }

    protected function prepare(array $data, ?Model $record): array
    {
        if (! $record) {
            $data['sort'] = (Faq::max('sort') ?? -1) + 1;
        }

        return $data;
    }

    /** Intercambia la posición con la pregunta vecina. */
    public function move(int $id, int $direction): void
    {
        $faq = Faq::findOrFail($id);
        $neighbor = Faq::where('sort', $direction < 0 ? '<' : '>', $faq->sort)
            ->orderBy('sort', $direction < 0 ? 'desc' : 'asc')->first();
        if (! $neighbor) {
            return;
        }
        DB::transaction(function () use ($faq, $neighbor) {
            [$a, $b] = [$faq->sort, $neighbor->sort];
            $faq->update(['sort' => $b]);
            $neighbor->update(['sort' => $a]);
        });
    }

    public function render()
    {
        return view('livewire.admin.faq-manager', [
            'items' => Faq::query()
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('question', 'like', '%'.$this->search.'%')->orWhere('answer', 'like', '%'.$this->search.'%')))
                ->orderBy('sort')->orderBy('id')->paginate(15),
            'canReorder' => $this->search === '',
        ]);
    }
}
