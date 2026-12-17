<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Documento clínico del paciente (PDF o imagen) en almacenamiento privado; sólo se sirve por rutas autorizadas. */
class PatientDocument extends Model
{
    public const CATEGORIES = ['informe' => 'Informe médico', 'imagen' => 'Imagen / estudio', 'receta' => 'Receta', 'consentimiento' => 'Consentimiento', 'externo' => 'Documento externo', 'otro' => 'Otro'];

    protected $fillable = ['patient_id', 'medical_encounter_id', 'title', 'category', 'path', 'original_name', 'mime', 'size', 'sha256', 'visible_to_patient', 'uploaded_by'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['visible_to_patient' => 'boolean'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
