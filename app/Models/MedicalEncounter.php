<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Atención médica registrada por el profesional. Todo el contenido clínico se cifra en la base de datos.
 * Borrador editable por su autor; una vez cerrada sólo admite correcciones con motivo (revisiones).
 * El sistema NO genera diagnósticos, tratamientos ni recomendaciones: todo lo escribe el profesional.
 */
class MedicalEncounter extends Model
{
    public const CLINICAL = ['reason', 'relevant_history', 'vitals', 'observations', 'diagnosis', 'treatment', 'indications', 'follow_up_notes', 'follow_up_date'];

    public const STATUSES = ['draft' => 'Borrador', 'closed' => 'Cerrada'];

    /** Signos vitales: unidad y rango de captura admitido (control de errores de digitación, no interpretación clínica). */
    public const VITALS = [
        'systolic' => ['Presión sistólica', 'mmHg', 50, 260],
        'diastolic' => ['Presión diastólica', 'mmHg', 30, 160],
        'heart_rate' => ['Frecuencia cardiaca', 'lpm', 20, 250],
        'resp_rate' => ['Frecuencia respiratoria', 'rpm', 5, 60],
        'temperature' => ['Temperatura', '°C', 30, 45],
        'spo2' => ['Saturación de oxígeno', '%', 50, 100],
        'weight' => ['Peso', 'kg', 0.3, 400],
        'height' => ['Talla', 'cm', 20, 250],
    ];

    protected $fillable = ['code', 'patient_id', 'professional_id', 'specialty_id', 'appointment_id', 'author_id', 'attended_at', 'status', 'reason', 'relevant_history', 'vitals',
        'observations', 'diagnosis', 'treatment', 'indications', 'follow_up_notes', 'follow_up_date', 'version', 'closed_at', 'closed_by'];

    protected $hidden = ['reason', 'relevant_history', 'vitals', 'observations', 'diagnosis', 'treatment', 'indications', 'follow_up_notes'];

    protected function casts(): array
    {
        return [
            'attended_at' => 'datetime',
            'closed_at' => 'datetime',
            'follow_up_date' => 'date',
            'reason' => 'encrypted',
            'relevant_history' => 'encrypted',
            'vitals' => 'encrypted:array',
            'observations' => 'encrypted',
            'diagnosis' => 'encrypted',
            'treatment' => 'encrypted',
            'indications' => 'encrypted',
            'follow_up_notes' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $e) => $e->code ??= 'TMP-'.Str::random(12));
        static::created(function (self $e) {
            if (str_starts_with($e->code, 'TMP-')) {
                $e->code = 'AT-'.str_pad((string) $e->id, 6, '0', STR_PAD_LEFT);
                $e->saveQuietly();
            }
        });
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public function bmi(): ?float
    {
        $w = (float) ($this->vitals['weight'] ?? 0);
        $h = (float) ($this->vitals['height'] ?? 0) / 100;

        return $w > 0 && $h > 0 ? round($w / ($h * $h), 1) : null;
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(AppointmentRequest::class, 'appointment_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(EncounterRevision::class)->latest('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class);
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class);
    }
}
