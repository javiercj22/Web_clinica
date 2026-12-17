<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Orden de laboratorio: uno o varios exámenes de un paciente, cada uno con su propio estado. */
class LabOrder extends Model
{
    public const STATUSES = [
        'registered' => ['Registrada', 'bg-slate-200 text-slate-800 dark:bg-slate-400/15 dark:text-slate-300'],
        'in_progress' => ['En proceso', 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300'],
        'completed' => ['Completada', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300'],
        'cancelled' => ['Cancelada', 'bg-rose-100 text-rose-900 dark:bg-rose-400/15 dark:text-rose-300'],
    ];

    public const PRIORITIES = ['normal' => 'Normal', 'urgent' => 'Urgente'];

    protected $fillable = ['code', 'patient_id', 'requested_by_professional_id', 'created_by', 'medical_encounter_id', 'priority', 'notes', 'requested_at', 'due_at', 'status'];

    protected $hidden = ['notes'];

    protected function casts(): array
    {
        return ['requested_at' => 'datetime', 'due_at' => 'datetime', 'notes' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $o) => $o->code ??= 'TMP-'.Str::random(12));
        static::created(function (self $o) {
            if (str_starts_with($o->code, 'TMP-')) {
                $o->code = 'LAB-'.$o->requested_at->format('ym').'-'.str_pad((string) $o->id, 5, '0', STR_PAD_LEFT);
                $o->saveQuietly();
            }
        });
    }

    /**
     * Órdenes visibles para un usuario del panel. Laboratorio, validación, recepción y administración: todas
     * (sin acceso a los informes salvo laboratorio/validación). Médico: las que solicitó o de pacientes
     * con los que tiene relación asistencial.
     */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if (! $user?->hasPermission('ordenes', 'view')) {
            return $q->whereRaw('1 = 0');
        }
        if ($user->role !== 'medico') {
            return $q;
        }
        $pro = $user->professional_id ?? 0;

        return $q->where(fn ($q) => $q->where('requested_by_professional_id', $pro)
            ->orWhereIn('patient_id', AppointmentRequest::select('patient_id')->whereNotNull('patient_id')->where('professional_id', $pro))
            ->orWhereIn('patient_id', MedicalEncounter::select('patient_id')->where('professional_id', $pro)));
    }

    /** Estado general a partir de los exámenes. */
    public function recomputeStatus(): void
    {
        $statuses = $this->items()->pluck('status');
        $active = $statuses->reject(fn ($s) => $s === 'cancelled');
        $status = match (true) {
            $active->isEmpty() => 'cancelled',
            $active->every(fn ($s) => $s === 'published') => 'completed',
            $active->every(fn ($s) => $s === 'registered') => 'registered',
            default => 'in_progress',
        };
        if ($status !== $this->status) {
            $this->update(['status' => $status]);
        }
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class, 'requested_by_professional_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function encounter(): BelongsTo
    {
        return $this->belongsTo(MedicalEncounter::class, 'medical_encounter_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public function samples(): HasMany
    {
        return $this->hasMany(LabSample::class)->latest('received_at');
    }
}
