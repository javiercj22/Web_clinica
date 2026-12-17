<?php

namespace App\Models;

use App\Support\Notifier;
use App\Support\PatientNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppointmentRequest extends Model
{
    public const STATUSES = [
        'pending' => ['label' => 'Pendiente', 'class' => 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300'],
        'confirmed' => ['label' => 'Confirmada', 'class' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300'],
        'rescheduled' => ['label' => 'Reprogramada', 'class' => 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300'],
        'cancelled' => ['label' => 'Cancelada', 'class' => 'bg-rose-100 text-rose-900 dark:bg-rose-400/15 dark:text-rose-300'],
        'attended' => ['label' => 'Atendida', 'class' => 'bg-indigo-100 text-indigo-900 dark:bg-indigo-400/15 dark:text-indigo-300'],
        'no_show' => ['label' => 'No asistió', 'class' => 'bg-slate-200 text-slate-800 dark:bg-slate-400/15 dark:text-slate-300'],
    ];

    /** Estados que ocupan un horario. */
    public const BLOCKING = ['pending', 'confirmed', 'rescheduled'];

    protected $fillable = ['patient_id', 'reference', 'specialty_id', 'service_id', 'professional_id', 'preferred_date', 'preferred_time', 'patient_name', 'patient_phone', 'patient_email', 'consent_at', 'status', 'handled_at', 'handled_by'];

    protected $casts = ['preferred_date' => 'date', 'consent_at' => 'datetime', 'handled_at' => 'datetime'];

    /**
     * Citas visibles para un usuario del panel: el médico sólo las de su propia ficha de profesional;
     * los roles sin permiso sobre citas, ninguna. Usar en TODA consulta de citas del panel.
     */
    public function scopeVisibleTo($query, ?User $user)
    {
        if (! $user?->hasPermission('citas', 'view')) {
            return $query->whereRaw('1 = 0');
        }

        return $user->role === 'medico' ? $query->where('professional_id', $user->professional_id ?? 0) : $query;
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function history(): HasMany
    {
        return $this->hasMany(AppointmentStatusChange::class)->latest('id');
    }

    public function scopeBlocking(Builder $q): Builder
    {
        return $q->whereIn('status', self::BLOCKING);
    }

    /** Horarios ocupados de un profesional en una fecha. Sin profesional, no se bloquea nada. */
    public static function takenSlots(?int $professionalId, string $date): array
    {
        if (! $professionalId) {
            return [];
        }

        return static::blocking()->where('professional_id', $professionalId)
            ->whereDate('preferred_date', $date)->pluck('preferred_time')->all();
    }

    public static function isSlotTaken(?int $professionalId, string $date, string $time, ?int $ignoreId = null): bool
    {
        return $professionalId && static::blocking()->where('professional_id', $professionalId)
            ->whereDate('preferred_date', $date)->where('preferred_time', $time)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->lockForUpdate()->exists();
    }

    public function reminderSlot(): string
    {
        return $this->patient_id.'-'.$this->preferred_date->toDateString().'-'.$this->preferred_time;
    }

    public static function newReference(): string
    {
        do {
            $ref = 'PG-'.strtoupper(Str::random(6));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    /** Cambia el estado y deja registro en el historial (auditoría). */
    public function transition(string $to, ?int $userId, ?string $detail = null, array $extra = []): void
    {
        abort_unless(array_key_exists($to, self::STATUSES), 422);

        DB::transaction(function () use ($to, $userId, $detail, $extra) {
            $from = $this->status;
            $this->update($extra + ['status' => $to, 'handled_at' => now(), 'handled_by' => $userId]);
            $this->history()->create(['user_id' => $userId, 'from_status' => $from, 'to_status' => $to, 'detail' => $detail]);
            AuditLog::record('status:'.$to, $this, $this->reference, $userId);
        });
        Notifier::appointmentStatus($this, $to);
        PatientNotifier::appointmentChanged($this, $to);
    }
}
