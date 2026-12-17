<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\EncounterRevision;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Support\Availability;
use App\Support\ClinicalAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Registro de una atención médica. Borrador → cerrada (firmada) → correcciones con motivo y versión.
 * Todas las comprobaciones de acceso se hacen en el servidor en cada petición.
 */
class EncounterEditor extends Component
{
    use AuthorizesModule;

    #[Locked]
    public int $patientId;

    #[Locked]
    public ?int $encounterId = null;

    #[Locked]
    public ?int $appointmentId = null;

    public array $form = [];

    public bool $amending = false;

    /** Justificación obligatoria cuando no hay relación asistencial previa (acceso excepcional auditado). */
    public string $justification = '';

    public string $amendReason = '';

    protected function moduleKey(): string
    {
        return 'atenciones';
    }

    public function mount(int $patientId, ?int $encounterId = null, ?int $appointmentId = null): void
    {
        $this->patientId = $patientId;
        $user = auth()->user();

        if ($encounterId) {
            $e = MedicalEncounter::where('patient_id', $patientId)->findOrFail($encounterId);
            abort_unless(ClinicalAccess::canViewEncounter($user, $e), 403);
            $this->encounterId = $e->id;
            $this->fillFrom($e);
            AuditLog::record('viewed', $e, $e->code);

            return;
        }

        $patient = Patient::findOrFail($patientId);
        abort_unless(ClinicalAccess::canStartEncounter($user, $patient), 403);
        // Cita opcional: debe ser del mismo paciente y de la agenda de este profesional.
        if ($appointmentId && AppointmentRequest::where('patient_id', $patient->id)->where('professional_id', $user->professional_id)->whereKey($appointmentId)->exists()) {
            $this->appointmentId = $appointmentId;
        }
        $this->form = [
            'attended_at' => CarbonImmutable::now(Availability::TZ)->format('Y-m-d\TH:i'),
            'reason' => '', 'relevant_history' => '', 'observations' => '', 'diagnosis' => '', 'treatment' => '', 'indications' => '',
            'follow_up_date' => '', 'follow_up_notes' => '',
            'vitals' => array_fill_keys(array_keys(MedicalEncounter::VITALS), ''),
        ];
    }

    private function fillFrom(MedicalEncounter $e): void
    {
        $this->form = [
            'attended_at' => $e->attended_at->timezone(Availability::TZ)->format('Y-m-d\TH:i'),
            'vitals' => array_merge(array_fill_keys(array_keys(MedicalEncounter::VITALS), ''), (array) $e->vitals),
            'follow_up_date' => $e->follow_up_date?->toDateString() ?? '',
        ] + collect(['reason', 'relevant_history', 'observations', 'diagnosis', 'treatment', 'indications', 'follow_up_notes'])->mapWithKeys(fn ($k) => [$k => (string) $e->{$k}])->all();
    }

    private function encounter(): ?MedicalEncounter
    {
        return $this->encounterId ? MedicalEncounter::where('patient_id', $this->patientId)->findOrFail($this->encounterId) : null;
    }

    protected function rules(bool $closing = false): array
    {
        $rules = [
            'form.attended_at' => ['required', 'date', 'before_or_equal:'.now()->addHour()->toDateTimeString(), 'after:'.now()->subYears(1)->toDateTimeString()],
            'form.reason' => ['required', 'string', 'min:3', 'max:2000'],
            'form.relevant_history' => ['nullable', 'string', 'max:4000'],
            'form.observations' => [$closing ? 'required' : 'nullable', 'string', 'max:6000'],
            'form.diagnosis' => [$closing ? 'required' : 'nullable', 'string', 'max:2000'],
            'form.treatment' => ['nullable', 'string', 'max:4000'],
            'form.indications' => ['nullable', 'string', 'max:4000'],
            'form.follow_up_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'form.follow_up_notes' => ['nullable', 'string', 'max:2000'],
        ];
        foreach (MedicalEncounter::VITALS as $k => [$label, $unit, $min, $max]) {
            $rules["form.vitals.$k"] = ['nullable', 'numeric', "between:$min,$max"];
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        $attrs = ['form.attended_at' => 'fecha de atención', 'form.reason' => 'motivo de consulta', 'form.observations' => 'observaciones / examen físico',
            'form.diagnosis' => 'diagnóstico', 'form.follow_up_date' => 'fecha de control', 'amendReason' => 'motivo de la corrección'];
        foreach (MedicalEncounter::VITALS as $k => [$label]) {
            $attrs["form.vitals.$k"] = mb_strtolower($label);
        }

        return $attrs;
    }

    private function clinicalData(): array
    {
        $f = $this->form;
        $vitals = array_filter(array_map(fn ($v) => $v === '' || $v === null ? null : (float) $v, (array) $f['vitals']), fn ($v) => $v !== null);
        $text = fn ($k) => filled($f[$k] ?? null) ? trim($f[$k]) : null;

        return [
            'attended_at' => CarbonImmutable::parse($f['attended_at'], Availability::TZ),
            'reason' => $text('reason'), 'relevant_history' => $text('relevant_history'), 'observations' => $text('observations'),
            'diagnosis' => $text('diagnosis'), 'treatment' => $text('treatment'), 'indications' => $text('indications'),
            'follow_up_notes' => $text('follow_up_notes'), 'follow_up_date' => $text('follow_up_date'),
            'vitals' => $vitals ?: null,
        ];
    }

    public function saveDraft(): void
    {
        $this->persist(false);
    }

    public function close(): void
    {
        $this->persist(true);
    }

    private function persist(bool $closing): void
    {
        $user = auth()->user();
        $e = $this->encounter();
        $breakGlass = false;
        if ($e) {
            abort_unless(ClinicalAccess::canEditDraft($user, $e), 403);
        } else {
            $patient = Patient::findOrFail($this->patientId);
            abort_unless(ClinicalAccess::canStartEncounter($user, $patient), 403);
            $breakGlass = ! $this->appointmentId && ClinicalAccess::needsJustification($user, $patient);
        }
        $this->validate($this->rules($closing) + (! empty($breakGlass) ? ['justification' => ['required', 'string', 'min:15', 'max:500']] : []));

        $e = DB::transaction(function () use ($e, $user, $closing, $breakGlass) {
            $data = $this->clinicalData();
            if (! $e) {
                $pro = $user->professional;
                $e = MedicalEncounter::create($data + [
                    'patient_id' => $this->patientId, 'professional_id' => $pro->id, 'specialty_id' => $pro->specialty_id,
                    'appointment_id' => $this->appointmentId, 'author_id' => $user->id, 'status' => 'draft',
                ]);
                AuditLog::record('created', $e, $e->code);
                if (! empty($breakGlass)) {
                    AuditLog::record('break_glass', $e, $e->code.' · Justificación: '.trim($this->justification));
                }
            } else {
                $e->update($data);
                AuditLog::record('updated', $e, $e->code.' (borrador)');
            }
            if ($closing) {
                $e->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $user->id]);
                AuditLog::record('encounter_closed', $e, $e->code);
                // La cita vinculada pasa a "Atendida".
                if ($e->appointment && in_array($e->appointment->status, ['confirmed', 'rescheduled', 'pending'], true)) {
                    $e->appointment->transition('attended', $user->id, 'Atención '.$e->code);
                }
            }

            return $e;
        });

        if (! $this->encounterId) {
            $this->redirectRoute('admin.encounters.show', ['encounter' => $e->id]);

            return;
        }
        $this->dispatch('toast', message: $closing ? 'Atención cerrada. A partir de ahora sólo admite correcciones con motivo.' : 'Borrador guardado.');
    }

    public function startAmend(): void
    {
        abort_unless(ClinicalAccess::canAmend(auth()->user(), $this->encounter()), 403);
        $this->amending = true;
        $this->amendReason = '';
    }

    public function cancelAmend(): void
    {
        $this->amending = false;
        $this->fillFrom($this->encounter());
        $this->resetValidation();
    }

    /** Corrección trazable: guarda la versión anterior (cifrada), el motivo, el autor y la fecha. */
    public function amend(): void
    {
        $user = auth()->user();
        $e = $this->encounter();
        abort_unless(ClinicalAccess::canAmend($user, $e), 403);
        $this->validate($this->rules(true) + ['amendReason' => ['required', 'string', 'min:10', 'max:500']]);

        DB::transaction(function () use ($e, $user) {
            $snapshot = collect(MedicalEncounter::CLINICAL)->mapWithKeys(fn ($k) => [$k => $e->{$k} instanceof \DateTimeInterface ? $e->{$k}->format('Y-m-d') : $e->{$k}])->all()
                + ['attended_at' => $e->attended_at->toIso8601String()];
            EncounterRevision::create(['medical_encounter_id' => $e->id, 'version' => $e->version, 'user_id' => $user->id, 'reason' => trim($this->amendReason), 'snapshot' => $snapshot]);
            $e->update($this->clinicalData() + ['version' => $e->version + 1]);
            AuditLog::record('encounter_amended', $e, $e->code.' v'.$e->version);
        });

        $this->amending = false;
        $this->dispatch('toast', message: 'Corrección registrada (versión '.$e->fresh()->version.').');
    }

    public function render()
    {
        $user = auth()->user();
        $e = $this->encounter()?->load(['professional:id,name', 'specialty:id,name', 'author:id,name', 'revisions.user:id,name', 'appointment']);
        $patient = Patient::findOrFail($this->patientId);

        return view('livewire.admin.encounter-editor', [
            'e' => $e,
            'patient' => $patient,
            'editable' => ! $e ? true : (ClinicalAccess::canEditDraft($user, $e) || ($this->amending && ClinicalAccess::canAmend($user, $e))),
            'canAmend' => $e && ClinicalAccess::canAmend($user, $e),
            'background' => (array) $patient->medical_background,
            'appointment' => $this->appointmentId ? AppointmentRequest::find($this->appointmentId) : $e?->appointment,
            'needsJustification' => ! $e && ! $this->appointmentId && ClinicalAccess::needsJustification($user, $patient),
        ]);
    }
}
