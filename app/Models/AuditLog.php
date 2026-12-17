<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bitácora de actividad del panel. No guarda datos personales de pacientes, sólo qué se hizo y sobre qué registro. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['patient_account_id', 'user_id', 'action', 'subject_type', 'subject_id', 'patient_id', 'description', 'ip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Acción realizada por un paciente desde el portal (sin usuario del personal). */
    public static function recordPortal(string $action, ?Model $subject, ?string $description, int $accountId, ?int $patientId = null): void
    {
        static::create([
            'user_id' => null, 'patient_account_id' => $accountId, 'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null, 'subject_id' => $subject?->getKey(),
            'patient_id' => $patientId ?? ($subject instanceof Patient ? $subject->getKey() : ($subject?->getAttribute('patient_id') ?: null)),
            'description' => $description ? mb_substr($description, 0, 255) : null, 'ip' => request()?->ip(),
        ]);
    }

    public static function record(string $action, ?Model $subject = null, ?string $description = null, ?int $userId = null): void
    {
        static::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            // Relaciona la acción con el paciente afectado (para su historial de actividad).
            'patient_id' => $subject instanceof Patient ? $subject->getKey() : ($subject?->getAttribute('patient_id') ?: null),
            'description' => $description ? mb_substr($description, 0, 255) : null,
            'ip' => request()?->ip(),
        ]);
    }
}
