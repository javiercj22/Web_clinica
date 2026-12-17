<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bitácora de actividad del panel. No guarda datos personales de pacientes, sólo qué se hizo y sobre qué registro. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'patient_id', 'description', 'ip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
