<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\LabOrder;
use App\Models\LabSample;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Control de muestras: pendientes de recepción y muestras registradas (recibidas o rechazadas). */
class LabSampleManager extends Component
{
    use AuthorizesModule, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $status = '';

    protected function moduleKey(): string
    {
        return 'muestras';
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $term = trim($this->search);

        return view('livewire.admin.lab-sample-manager', [
            'awaiting' => LabOrder::whereHas('items', fn ($q) => $q->where('status', 'registered'))
                ->with('patient:id,first_name,last_name,record_number')->withCount(['items as pending_count' => fn ($q) => $q->where('status', 'registered')])
                ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 ELSE 1 END")->oldest('requested_at')->take(12)->get(),
            'samples' => LabSample::with(['order.patient:id,first_name,last_name,record_number', 'receiver:id,name'])->withCount('items')
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', "%$term%")->orWhereHas('order', fn ($o) => $o->where('code', 'like', "%$term%")->orWhereHas('patient', fn ($p) => $p->search($term)))))
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->latest('received_at')->paginate(15),
        ]);
    }
}
