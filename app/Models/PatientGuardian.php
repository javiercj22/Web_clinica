<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Representación legal verificada por el centro (padre, madre, tutor): permite consultar al representado en el portal. */
class PatientGuardian extends Model
{
    public const RELATIONSHIPS = ['madre' => 'Madre', 'padre' => 'Padre', 'tutor' => 'Tutor legal', 'representante' => 'Representante legal'];

    protected $fillable = ['guardian_patient_id', 'ward_patient_id', 'relationship', 'evidence', 'verified_at', 'verified_by', 'revoked_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'guardian_patient_id');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'ward_patient_id');
    }
}
