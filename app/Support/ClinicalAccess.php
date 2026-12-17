<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\Patient;
use App\Models\User;

/**
 * Reglas de acceso a la información clínica (comprobadas en el servidor en cada petición).
 *
 * - Historial clínico y atenciones: sólo médicos con RELACIÓN ASISTENCIAL con el paciente
 *   (una atención suya, una cita con su ficha de profesional o un examen que solicitó).
 * - Los perfiles administrativos (superadministrador, administrador, recepción, editor) no
 *   acceden a la información clínica aunque gestionen los datos personales del paciente.
 */
class ClinicalAccess
{
    public static function hasCareRelationship(User $user, Patient $patient): bool
    {
        if ($user->role !== 'medico' || ! $user->professional_id) {
            return false;
        }
        $pro = $user->professional_id;

        return AppointmentRequest::where('patient_id', $patient->id)->where('professional_id', $pro)->exists()
            || (class_exists(\App\Models\MedicalEncounter::class) && \App\Models\MedicalEncounter::where('patient_id', $patient->id)->where('professional_id', $pro)->exists())
            || (class_exists(\App\Models\LabOrder::class) && \App\Models\LabOrder::where('patient_id', $patient->id)->where('requested_by_professional_id', $pro)->exists());
    }

    public static function canViewClinical(User $user, Patient $patient): bool
    {
        return $user->hasPermission('historial', 'view') && self::hasCareRelationship($user, $patient);
    }

    /** Resultados de laboratorio: personal de laboratorio y validación; médicos con relación asistencial. */
    public static function canViewResults(User $user, Patient $patient): bool
    {
        if (! $user->hasPermission('resultados', 'view')) {
            return false;
        }

        return in_array($user->role, ['laboratorio', 'validador'], true) || self::hasCareRelationship($user, $patient);
    }
}
