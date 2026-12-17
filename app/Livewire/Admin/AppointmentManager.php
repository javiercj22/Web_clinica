<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AppointmentRequest;
use App\Models\Specialty;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Gestión de solicitudes de cita — módulo FUNCIONAL con historial de estados. */
class AppointmentManager extends Component
{
    use AuthorizesModule, WithPagination;

    protected function moduleKey(): string
    {
        return 'citas';
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $specialty = '';

    public ?int $selectedId = null;

    public bool $rescheduling = false;

    public string $newDate = '';

    public string $newTime = '';

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'specialty'])) {
            $this->resetPage();
        }
    }

    public function open(int $id): void
    {
        $this->selectedId = $this->scoped(AppointmentRequest::query())->findOrFail($id)->id;
        $this->rescheduling = false;
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->reset('selectedId', 'rescheduling', 'newDate', 'newTime');
    }

    /** Las acciones sobre citas exigen permiso de modificación (el médico sólo consulta su agenda). */
    private function authorizeUpdate(): void
    {
        abort_unless(auth()->user()->hasPermission('citas', 'update'), 403);
    }

    /** Médico: sólo ve las citas de su propia ficha de profesional. */
    private function scoped($query)
    {
        $user = auth()->user();

        return $user->role === 'medico' ? $query->where('professional_id', $user->professional_id ?? 0) : $query;
    }

    public function markAttended(): void
    {
        $this->authorizeUpdate();
        $a = $this->selected();
        abort_unless(in_array($a->status, ['confirmed', 'rescheduled'], true), 422);
        $a->transition('attended', auth()->id(), 'Paciente atendido');
        $this->dispatch('toast', message: 'Cita marcada como atendida.');
    }

    public function markNoShow(): void
    {
        $this->authorizeUpdate();
        $a = $this->selected();
        abort_unless(in_array($a->status, ['confirmed', 'rescheduled'], true), 422);
        $a->transition('no_show', auth()->id(), 'El paciente no asistió');
        $this->dispatch('toast', message: 'Registrada la inasistencia.');
    }

    public function confirm(): void
    {
        $this->authorizeUpdate();
        $a = $this->selected();
        abort_unless(in_array($a->status, ['pending', 'rescheduled'], true), 422);
        $a->transition('confirmed', auth()->id(), 'Confirmada con el paciente');
        $this->dispatch('toast', message: 'Cita confirmada.');
    }

    public function cancel(): void
    {
        $this->authorizeUpdate();
        $a = $this->selected();
        abort_unless(in_array($a->status, AppointmentRequest::BLOCKING, true), 422);
        $a->transition('cancelled', auth()->id(), 'Cancelada desde el panel');
        $this->dispatch('toast', message: 'Solicitud cancelada.');
    }

    public function startReschedule(): void
    {
        $this->authorizeUpdate();
        $a = $this->selected();
        abort_unless(in_array($a->status, AppointmentRequest::BLOCKING, true), 422);
        $this->newDate = $a->preferred_date->toDateString();
        $this->newTime = $a->preferred_time;
        $this->rescheduling = true;
    }

    public function reschedule(): void
    {
        $this->authorizeUpdate();
        $a = $this->selected();
        abort_unless(in_array($a->status, AppointmentRequest::BLOCKING, true), 422);
        $today = CarbonImmutable::now('America/Guayaquil')->toDateString();
        $this->validate([
            'newDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'newTime' => ['required', 'date_format:H:i'],
        ], [], ['newDate' => 'fecha', 'newTime' => 'horario']);

        if (! in_array($this->newTime, Availability::offered($a->professional_id, $a->specialty_id, $this->newDate), true)) {
            $this->addError('newTime', 'Ese horario está fuera de la agenda o el día está bloqueado.');

            return;
        }

        $ok = DB::transaction(function () use ($a) {
            if (AppointmentRequest::isSlotTaken($a->professional_id, $this->newDate, $this->newTime, $a->id)) {
                return false;
            }
            $detail = sprintf('De %s %s a %s %s', $a->preferred_date->format('d/m/Y'), $a->preferred_time, CarbonImmutable::parse($this->newDate)->format('d/m/Y'), $this->newTime);
            $a->transition('rescheduled', auth()->id(), $detail, ['preferred_date' => $this->newDate, 'preferred_time' => $this->newTime]);

            return true;
        });

        if (! $ok) {
            $this->addError('newTime', 'Ese horario ya está ocupado para este profesional.');

            return;
        }
        $this->rescheduling = false;
        $this->dispatch('toast', message: 'Cita reprogramada.');
    }

    private function selected(): AppointmentRequest
    {
        abort_unless($this->selectedId, 404);

        return $this->scoped(AppointmentRequest::query())->findOrFail($this->selectedId);
    }

    public function render()
    {
        $base = $this->scoped(AppointmentRequest::query())
            ->when($this->specialty, fn ($q) => $q->where('specialty_id', $this->specialty))
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('patient_name', 'like', '%'.$this->search.'%')
                ->orWhere('reference', 'like', '%'.$this->search.'%')
                ->orWhere('patient_phone', 'like', '%'.$this->search.'%')));

        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('livewire.admin.appointment-manager', [
            'canUpdate' => auth()->user()->hasPermission('citas', 'update'),
            'items' => (clone $base)->with(['specialty:id,name', 'professional:id,name'])
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->latest()->paginate(10),
            'counts' => $counts,
            'total' => $counts->sum(),
            'statuses' => AppointmentRequest::STATUSES,
            'specialties' => Specialty::orderBy('name')->pluck('name', 'id'),
            'selected' => $this->selectedId ? AppointmentRequest::with(['specialty', 'professional', 'history.user'])->find($this->selectedId) : null,
            'slots' => $this->rescheduling && $this->selectedId && $this->newDate
                ? (fn ($a) => $a ? Availability::offered($a->professional_id, $a->specialty_id, $this->newDate) : [])(AppointmentRequest::find($this->selectedId))
                : [],
        ]);
    }
}
