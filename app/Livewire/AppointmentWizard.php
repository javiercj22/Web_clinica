<?php

namespace App\Livewire;

use App\Models\AppointmentRequest;
use App\Models\Professional;
use App\Models\Service;
use App\Support\Availability;
use App\Support\Notifier;
use App\Models\Specialty;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Asistente de solicitud de cita: persiste en appointment_requests con estado "pending".
 * La disponibilidad excluye horarios ya solicitados al profesional elegido y se vuelve
 * a comprobar dentro de una transacción al enviar (evita la doble reserva).
 * No se guardan comentarios libres (minimización de datos de salud).
 */
class AppointmentWizard extends Component
{
    public const STEPS = ['Especialidad', 'Profesional', 'Fecha', 'Horario', 'Tus datos', 'Revisión'];

    public int $step = 1;

    public ?int $specialtyId = null;

    public ?int $professionalId = null;   // 0 = sin preferencia

    public ?string $date = null;

    public ?string $time = null;

    public ?int $serviceId = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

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
    public function services(): Collection
    {
        return Service::active()->where('specialty_id', $this->specialtyId)->get(['id', 'name', 'duration_minutes', 'price']);
    }

    #[Computed]
    public function days(): Collection
    {
        $today = CarbonImmutable::now(Availability::TZ)->startOfDay();
        $pro = $this->professionalId ?: null;

        // Próximos días con al menos un horario libre (según agenda, bloqueos y citas tomadas).
        return collect(Availability::availableDays($pro, $this->specialtyId, $today->addDay(), $today->addDays(30)))
            ->map(fn ($d) => CarbonImmutable::parse($d, Availability::TZ))
            ->take(14)
            ->values();
    }

    #[Computed]
    public function slots(): array
    {
        if (! $this->date) {
            return [];
        }
        return Availability::slots($this->professionalId ?: null, $this->specialtyId, $this->date);
    }

    public function selectSpecialty(int $id): void
    {
        $this->specialtyId = $id;
        $this->serviceId = null;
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
        $key = 'appointment:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['time' => 'Has enviado varias solicitudes seguidas. Intenta nuevamente en unos minutos.']);
        }

        // Revalidación completa en servidor: el estado del componente llega desde el navegador.
        $professionalId = (int) $this->professionalId ?: null;
        $data = $this->validate([
            'specialtyId' => ['required', 'integer', Rule::exists('specialties', 'id')->where('is_active', true)],
            'professionalId' => $professionalId
                ? ['integer', Rule::exists('professionals', 'id')->where('is_active', true)->where('specialty_id', $this->specialtyId)]
                : ['nullable'],
            'date' => ['required', Rule::in($this->days->map->toDateString()->all())],
            'time' => ['required', Rule::in(array_keys(array_filter($this->slots)))],
            'serviceId' => ['nullable', 'integer', Rule::exists('services', 'id')->where('is_active', true)->where('specialty_id', $this->specialtyId)],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'consent' => ['accepted'],
        ]);

        $appointment = DB::transaction(function () use ($data, $professionalId) {
            if (AppointmentRequest::isSlotTaken($professionalId, $data['date'], $data['time'])) {
                return null;
            }

            $a = AppointmentRequest::create([
                'reference' => AppointmentRequest::newReference(),
                'specialty_id' => $data['specialtyId'],
                'service_id' => $data['serviceId'] ?: null,
                'professional_id' => $professionalId,
                'preferred_date' => $data['date'],
                'preferred_time' => $data['time'],
                'patient_name' => trim($data['name']),
                'patient_phone' => trim($data['phone']),
                'patient_email' => $data['email'] ?: null,
                'consent_at' => now(),
                'status' => 'pending',
            ]);
            $a->history()->create(['to_status' => 'pending', 'detail' => 'Solicitud recibida desde el sitio web']);

            return $a;
        });

        if (! $appointment) {
            $this->time = null;
            $this->step = 4;
            unset($this->slots);
            $this->addError('time', 'Ese horario acaba de ser solicitado. Elige otro, por favor.');

            return;
        }

        RateLimiter::hit($key, 600);
        Notifier::newAppointment($appointment);
        $this->reference = $appointment->reference;
        $this->submitted = true;
        $this->reset('name', 'phone', 'email');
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
