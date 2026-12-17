<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\MedicalEncounter;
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
        if ($user->role !== 'medico' || ! $user->professional_id || ! $user->is_active) {
            return false;
        }
        $pro = $user->professional_id;

        return AppointmentRequest::where('patient_id', $patient->id)->where('professional_id', $pro)->exists()
            || MedicalEncounter::where('patient_id', $patient->id)->where('professional_id', $pro)->exists()
            // Sólo cuentan las órdenes que el propio médico registró (no las cargadas por terceros a su nombre).
            || \App\Models\LabOrder::where('patient_id', $patient->id)->where('requested_by_professional_id', $pro)->where('created_by', $user->id)->exists();
    }

    public static function canViewClinical(User $user, Patient $patient): bool
    {
        return $user->hasPermission('historial', 'view') && self::hasCareRelationship($user, $patient);
    }

    /**
     * Puede abrir una atención: médico con ficha de profesional y paciente activo. Si todavía NO existe relación
     * asistencial (cita asignada, atención o examen previo), la apertura exige una justificación escrita que
     * queda en la bitácora como acceso excepcional («break-glass») para su revisión por la administración.
     */
    public static function canStartEncounter(User $user, Patient $patient): bool
    {
        return $user->hasPermission('atenciones', 'create') && $user->role === 'medico' && $user->professional_id && $patient->status === 'active';
    }

    public static function needsJustification(User $user, Patient $patient): bool
    {
        return ! self::hasCareRelationship($user, $patient);
    }

    /** Los borradores sólo los ve su autor; las atenciones cerradas, los médicos con relación asistencial. */
    public static function canViewEncounter(User $user, MedicalEncounter $e): bool
    {
        if (! $user->hasPermission('atenciones', 'view')) {
            return false;
        }
        if (! $e->isClosed()) {
            return $e->author_id === $user->id;
        }

        return self::canViewClinical($user, $e->patient);
    }

    public static function canEditDraft(User $user, MedicalEncounter $e): bool
    {
        return ! $e->isClosed() && $e->author_id === $user->id && $user->hasPermission('atenciones', 'update');
    }

    /** Corrección de una atención cerrada: sólo el profesional que la registró, con motivo obligatorio. */
    public static function canAmend(User $user, MedicalEncounter $e): bool
    {
        return $e->isClosed() && $user->hasPermission('atenciones', 'update') && $user->professional_id === $e->professional_id;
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
