<?php

namespace App\Livewire;

use App\Models\Professional;
use App\Models\Specialty;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Asistente de solicitud de cita — MODO DEMOSTRACIÓN.
 * No guarda nada en la base de datos ni envía notificaciones.
 * Los horarios son generados (no reflejan disponibilidad real).
 * Etapa 6: persistir en appointment_requests y validar contra la agenda.
 */
class AppointmentWizard extends Component
{
    public const STEPS = ['Especialidad', 'Profesional', 'Fecha', 'Horario', 'Tus datos', 'Revisión'];

    public int $step = 1;

    public ?int $specialtyId = null;

    public ?int $professionalId = null;   // 0 = sin preferencia

    public ?string $date = null;

    public ?string $time = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $notes = '';

    public bool $consent = false;

    #[Locked]
    public bool $submitted = false;

    #[Locked]
    public ?string $reference = null;

    public function mount(?string $specialty = null, $professional = null): void
    {
        if ($specialty && $s = Specialty::active()->where('slug', $specialty)->first()) {
            $this->specialtyId = $s->id;
            $this->step = 2;
            if ($professional && $s->professionals()->whereKey((int) $professional)->exists()) {
                $this->professionalId = (int) $professional;
                $this->step = 3;
            }
        }
    }

    #[Computed]
    public function specialties(): Collection
    {
        return Specialty::active()->get(['id', 'name', 'icon', 'summary', 'category']);
    }

    #[Computed]
    public function professionals(): Collection
    {
        return Professional::active()->where('specialty_id', $this->specialtyId)->get();
    }

    #[Computed]
    public function days(): Collection
    {
        $today = CarbonImmutable::now('America/Guayaquil')->startOfDay();

        return collect(range(1, 21))
            ->map(fn ($i) => $today->addDays($i))
            ->reject(fn ($d) => $d->isSunday())
            ->take(14)
            ->values();
    }

    #[Computed]
    public function slots(): array
    {
        if (! $this->date) {
            return [];
        }
        // Disponibilidad simulada y determinista por fecha.
        $seed = crc32($this->date.$this->professionalId);
        $all = ['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00'];

        return collect($all)->mapWithKeys(fn ($t, $i) => [$t => (($seed >> ($i % 31)) & 3) !== 0])->all();
    }

    public function selectSpecialty(int $id): void
    {
        $this->specialtyId = $id;
        $this->professionalId = null;
        $this->time = null;
        $this->step = 2;
    }

    public function selectProfessional(int $id): void
    {
        $this->professionalId = $id;
        $this->step = 3;
    }

    public function selectDate(string $date): void
    {
        $this->date = $date;
        $this->time = null;
        $this->step = 4;
    }

    public function selectTime(string $time): void
    {
        if (($this->slots[$time] ?? false) === true) {
            $this->time = $time;
            $this->step = 5;
        }
    }

    public function goTo(int $step): void
    {
        if ($step < $this->step && ! $this->submitted) {
            $this->step = max(1, $step);
        }
    }

    public function back(): void
    {
        $this->goTo($this->step - 1);
    }

    public function review(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'notes' => ['nullable', 'string', 'max:300'],
            'consent' => ['accepted'],
        ], [
            'name.required' => 'Ingresa tu nombre.',
            'name.min' => 'El nombre es demasiado corto.',
            'phone.required' => 'Ingresa un número de contacto.',
            'phone.regex' => 'Ingresa un número de teléfono válido.',
            'email.email' => 'Ingresa un correo válido.',
            'consent.accepted' => 'Debes aceptar el aviso de privacidad para continuar.',
        ]);
        $this->step = 6;
    }

    public function submit(): void
    {
        abort_unless($this->specialtyId && $this->date && $this->time, 422);

        // DEMOSTRACIÓN: no se almacena ni envía información. Se descartan los datos personales.
        $this->reference = 'DEMO-'.strtoupper(substr(md5(uniqid('', true)), 0, 6));
        $this->submitted = true;
        $this->reset('name', 'phone', 'email', 'notes');
    }

    public function restart(): void
    {
        $this->reset();
    }

    public function render()
    {
        return view('livewire.appointment-wizard', [
            'specialty' => $this->specialties->firstWhere('id', $this->specialtyId),
            'professional' => $this->professionalId ? Professional::find($this->professionalId) : null,
        ]);
    }
}
