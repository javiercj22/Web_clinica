<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\ScheduleBlock;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Horarios — módulo FUNCIONAL: agenda semanal por profesional y bloqueos (vacaciones, feriados).
 * Lo que se guarda aquí define los horarios que ofrece el asistente de citas.
 */
class ScheduleManager extends Component
{
    use AuthorizesModule;

    #[Url(as: 'profesional')]
    public ?int $professionalId = null;

    /** @var array<int, array<int, array{start:string,end:string,step:int}>> weekday => rangos */
    public array $week = [];

    public bool $usesDefault = true;

    public array $block = ['scope' => 'professional', 'starts_on' => '', 'ends_on' => '', 'reason' => ''];

    protected function moduleKey(): string
    {
        return 'horarios';
    }

    public function mount(): void
    {
        $this->professionalId ??= Professional::active()->value('id');
        $this->loadWeek();
    }

    public function selectProfessional(int $id): void
    {
        $this->professionalId = Professional::findOrFail($id)->id;
        $this->resetValidation();
        $this->loadWeek();
    }

    private function loadWeek(): void
    {
        $this->week = array_fill_keys(array_keys(ProfessionalSchedule::WEEKDAYS), []);
        $rows = $this->professionalId ? ProfessionalSchedule::where('professional_id', $this->professionalId)->orderBy('starts_at')->get() : collect();
        $this->usesDefault = $rows->isEmpty();

        if ($this->usesDefault) {
            // Precarga el horario del centro para editarlo como punto de partida.
            foreach (config('clinic.default_schedule', []) as $wd => $ranges) {
                foreach ($ranges as $r) {
                    $this->week[$wd][] = ['start' => $r[0], 'end' => $r[1], 'step' => $r[2] ?? 30];
                }
            }

            return;
        }
        foreach ($rows as $r) {
            $this->week[$r->weekday][] = ['start' => $r->starts_at, 'end' => $r->ends_at, 'step' => $r->slot_minutes];
        }
    }

    public function addRange(int $weekday): void
    {
        abort_unless(isset(ProfessionalSchedule::WEEKDAYS[$weekday]), 400);
        $last = end($this->week[$weekday]) ?: null;
        $this->week[$weekday][] = $last ? ['start' => $last['end'], 'end' => min('20:00', $last['end'] === '12:00' ? '17:00' : '20:00'), 'step' => $last['step']] : ['start' => '08:00', 'end' => '12:00', 'step' => 30];
    }

    public function removeRange(int $weekday, int $i): void
    {
        unset($this->week[$weekday][$i]);
        $this->week[$weekday] = array_values($this->week[$weekday]);
    }

    public function copyToWeekdays(int $from): void
    {
        foreach ([1, 2, 3, 4, 5] as $wd) {
            $this->week[$wd] = $this->week[$from];
        }
    }

    public function save(): void
    {
        abort_unless($this->professionalId, 400);
        $this->validate([
            'week' => ['array'],
            'week.*' => ['array', 'max:6'],
            'week.*.*.start' => ['required', 'date_format:H:i'],
            'week.*.*.end' => ['required', 'date_format:H:i'],
            'week.*.*.step' => ['required', 'integer', 'in:10,15,20,30,40,45,60'],
        ], [], ['week.*.*.start' => 'inicio', 'week.*.*.end' => 'fin', 'week.*.*.step' => 'duración']);

        // Coherencia: fin > inicio y sin solapamientos en el mismo día.
        foreach ($this->week as $wd => $ranges) {
            $sorted = collect($ranges)->sortBy('start')->values();
            foreach ($sorted as $i => $r) {
                if ($r['end'] <= $r['start']) {
                    $this->addError("week.$wd", ProfessionalSchedule::WEEKDAYS[$wd].': la hora de fin debe ser posterior al inicio.');

                    return;
                }
                if ($i > 0 && $r['start'] < $sorted[$i - 1]['end']) {
                    $this->addError("week.$wd", ProfessionalSchedule::WEEKDAYS[$wd].': hay rangos que se solapan.');

                    return;
                }
            }
        }

        $pro = Professional::findOrFail($this->professionalId);
        DB::transaction(function () use ($pro) {
            ProfessionalSchedule::where('professional_id', $pro->id)->delete();
            foreach ($this->week as $wd => $ranges) {
                foreach ($ranges as $r) {
                    ProfessionalSchedule::create(['professional_id' => $pro->id, 'weekday' => $wd, 'starts_at' => $r['start'], 'ends_at' => $r['end'], 'slot_minutes' => $r['step']]);
                }
            }
        });
        $this->usesDefault = false;
        AuditLog::record('updated', $pro, 'Horario semanal de '.$pro->name);
        $this->dispatch('toast', message: 'Horario guardado.');
    }

    public function useDefault(): void
    {
        $pro = Professional::findOrFail($this->professionalId);
        ProfessionalSchedule::where('professional_id', $pro->id)->delete();
        AuditLog::record('updated', $pro, 'Horario de '.$pro->name.' vuelve al del centro');
        $this->loadWeek();
        $this->dispatch('toast', message: 'Ahora usa el horario del centro.');
    }

    public function addBlock(): void
    {
        $today = CarbonImmutable::now(Availability::TZ)->toDateString();
        $this->validate([
            'block.scope' => ['required', 'in:professional,center'],
            'block.starts_on' => ['required', 'date', 'after_or_equal:'.$today],
            'block.ends_on' => ['required', 'date', 'after_or_equal:block.starts_on'],
            'block.reason' => ['nullable', 'string', 'max:120'],
        ], [], ['block.starts_on' => 'desde', 'block.ends_on' => 'hasta', 'block.reason' => 'motivo']);

        $b = ScheduleBlock::create([
            'professional_id' => $this->block['scope'] === 'center' ? null : $this->professionalId,
            'starts_on' => $this->block['starts_on'],
            'ends_on' => $this->block['ends_on'],
            'reason' => $this->block['reason'] ?: null,
        ]);
        AuditLog::record('created', $b, ($b->professional_id ? 'Bloqueo de agenda' : 'Cierre del centro').' '.$b->starts_on->format('d/m').'–'.$b->ends_on->format('d/m'));
        $this->block = ['scope' => $this->block['scope'], 'starts_on' => '', 'ends_on' => '', 'reason' => ''];
        $this->dispatch('toast', message: 'Bloqueo agregado.');
    }

    public function removeBlock(int $id): void
    {
        $b = ScheduleBlock::findOrFail($id);
        $b->delete();
        AuditLog::record('deleted', $b, 'Bloqueo '.$b->starts_on->format('d/m').'–'.$b->ends_on->format('d/m'));
        $this->dispatch('toast', message: 'Bloqueo eliminado.');
    }

    public function render()
    {
        $today = CarbonImmutable::now(Availability::TZ)->startOfDay();
        $pro = $this->professionalId ? Professional::with('specialty:id,name')->find($this->professionalId) : null;

        return view('livewire.admin.schedule-manager', [
            'professionals' => Professional::with('specialty:id,name')->withCount('schedules')->orderBy('sort')->get(),
            'pro' => $pro,
            'weekdays' => ProfessionalSchedule::WEEKDAYS,
            'blocks' => ScheduleBlock::with('professional:id,name')
                ->where(fn ($q) => $q->whereNull('professional_id')->orWhere('professional_id', $this->professionalId))
                ->whereDate('ends_on', '>=', $today->toDateString())->orderBy('starts_on')->get(),
            'preview' => $pro ? collect(range(1, 7))->map(fn ($i) => $today->addDays($i))->map(fn ($d) => [
                'day' => $d,
                'slots' => count(Availability::offered($pro->id, $pro->specialty_id, $d->toDateString())),
            ]) : collect(),
        ]);
    }
}
