<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Colas de trabajo de resultados: por cargar, por validar, por publicar y publicados. */
class LabResultQueue extends Component
{
    use AuthorizesModule, WithPagination;

    public const QUEUES = [
        'processing' => 'Por cargar informe',
        'pending_validation' => 'Por validar',
        'validated' => 'Por publicar',
        'published' => 'Publicados',
    ];

    #[Url(as: 'cola')]
    public string $queue = 'pending_validation';

    #[Url(as: 'q')]
    public string $search = '';

    protected function moduleKey(): string
    {
        return 'resultados';
    }

    public function updating($name): void
    {
        if (in_array($name, ['queue', 'search'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless(isset(self::QUEUES[$this->queue]), 404);
        $visible = LabOrder::visibleTo($user)->select('id');
        $term = trim($this->search);
        $base = LabOrderItem::whereIn('lab_order_id', $visible);

        return view('livewire.admin.lab-result-queue', [
            'counts' => (clone $base)->whereIn('status', array_keys(self::QUEUES))->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'items' => (clone $base)->where('status', $this->queue)
                ->with(['exam:id,code,name', 'order.patient:id,first_name,last_name,record_number', 'currentDocument.uploader:id,name', 'validator:id,name'])
                ->when($term !== '', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('code', 'like', "%$term%")->orWhereHas('patient', fn ($p) => $p->search($term))))
                ->orderBy($this->queue === 'published' ? 'published_at' : 'due_at', $this->queue === 'published' ? 'desc' : 'asc')
                ->paginate(20),
        ]);
    }
}
