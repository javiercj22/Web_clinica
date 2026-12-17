<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\LabExam;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabSample;
use App\Support\ClinicalAccess;
use App\Support\LabWorkflow;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Detalle de una orden: progreso de cada examen, muestras, informes (versiones) y su historial.
 * Las reglas y permisos de cada paso los aplica LabWorkflow; aquí sólo se orquesta la interfaz.
 */
class LabOrderShow extends Component
{
    use AuthorizesModule, WithFileUploads;

    #[Locked]
    public int $orderId;

    public array $sampleItems = [];

    public string $sampleType = '';

    public string $sampleNotes = '';

    public ?int $uploadItem = null;

    public $file = null;

    public string $issuedAt = '';

    public string $correctionReason = '';

    /** Acción que requiere motivo: [acción, id]. */
    public ?array $pending = null;

    public string $reason = '';

    protected function moduleKey(): string
    {
        return 'ordenes';
    }

    private function order(): LabOrder
    {
        return LabOrder::visibleTo(auth()->user())->findOrFail($this->orderId);
    }

    private function item(int $id): LabOrderItem
    {
        return $this->order()->items()->findOrFail($id);
    }

    public function receiveSample(): void
    {
        $this->validate(['sampleItems' => ['required', 'array', 'min:1'], 'sampleType' => ['required', 'in:'.implode(',', array_keys(LabExam::SAMPLE_TYPES))], 'sampleNotes' => ['nullable', 'string', 'max:500']],
            ['sampleItems.required' => 'Marca los exámenes que usan esta muestra.'], ['sampleType' => 'tipo de muestra']);
        $s = LabWorkflow::receiveSample(auth()->user(), $this->order(), array_map('intval', $this->sampleItems), $this->sampleType, trim($this->sampleNotes));
        $this->reset('sampleItems', 'sampleType', 'sampleNotes');
        $this->dispatch('toast', message: 'Muestra '.$s->code.' registrada.');
    }

    public function startProcessing(int $id): void
    {
        LabWorkflow::startProcessing(auth()->user(), $this->item($id));
        $this->dispatch('toast', message: 'Examen en procesamiento.');
    }

    public function openUpload(int $id): void
    {
        abort_unless(auth()->user()->hasPermission('resultados', 'create'), 403);
        $this->uploadItem = $this->item($id)->id;
        $this->issuedAt = now()->toDateString();
        $this->reset('file', 'correctionReason');
        $this->resetValidation();
    }

    public function upload(): void
    {
        $item = $this->item((int) $this->uploadItem);
        $this->validate([
            'file' => \App\Support\DocumentStore::rules(),
            'issuedAt' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$item->order->requested_at->toDateString()],
        ], [], ['file' => 'informe PDF', 'issuedAt' => 'fecha de emisión']);
        $doc = LabWorkflow::uploadResult(auth()->user(), $item, $this->file, $this->issuedAt, trim($this->correctionReason) ?: null);
        $this->reset('file', 'uploadItem', 'correctionReason');
        $this->dispatch('toast', message: 'Informe v'.$doc->version.' cargado: queda pendiente de validación.');
    }

    public function validateItem(int $id, int $documentId): void
    {
        LabWorkflow::validate(auth()->user(), $this->item($id), $documentId);
        $this->dispatch('toast', message: 'Resultado validado.');
    }

    public function publish(int $id): void
    {
        LabWorkflow::publish(auth()->user(), $this->item($id));
        $this->dispatch('toast', message: 'Resultado publicado. El paciente recibe un aviso sin datos clínicos.');
    }

    public function ask(string $action, int $id): void
    {
        abort_unless(in_array($action, ['cancel', 'revoke', 'rejectValidation', 'rejectSample'], true), 400);
        $this->pending = [$action, $id];
        $this->reason = '';
        $this->resetValidation();
    }

    public function confirmPending(): void
    {
        [$action, $id] = $this->pending ?? [null, null];
        $user = auth()->user();
        match ($action) {
            'cancel' => LabWorkflow::cancel($user, $this->item($id), $this->reason),
            'revoke' => LabWorkflow::revoke($user, $this->item($id), $this->reason),
            'rejectValidation' => LabWorkflow::rejectValidation($user, $this->item($id), $this->reason),
            'rejectSample' => LabWorkflow::rejectSample($user, LabSample::where('lab_order_id', $this->order()->id)->findOrFail($id), $this->reason),
            default => abort(400),
        };
        $this->pending = null;
        $this->dispatch('toast', message: 'Cambio registrado con su motivo.');
    }

    public function render()
    {
        $user = auth()->user();
        $order = $this->order()->load(['patient', 'professional:id,name', 'creator:id,name', 'samples.receiver:id,name',
            'items.exam', 'items.sample', 'items.validator:id,name', 'items.documents.uploader:id,name', 'items.history.user:id,name']);

        return view('livewire.admin.lab-order-show', [
            'o' => $order,
            'canDocs' => ClinicalAccess::canViewResults($user, $order->patient),
            'can' => fn (string $module, string $action) => $user->hasPermission($module, $action),
            'distinct' => (bool) config('security.lab.distinct_validator', true),
            'me' => $user->id,
        ]);
    }
}
