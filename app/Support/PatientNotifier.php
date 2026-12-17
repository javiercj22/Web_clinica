<?php

namespace App\Support;

use App\Models\Patient;

/**
 * Avisos al paciente (portal + correo). Se completa en la fase del portal privado.
 * Regla: los mensajes externos nunca incluyen diagnósticos, resultados ni información clínica.
 */
class PatientNotifier
{
    public static function resultsAvailable(Patient $patient, string $orderCode): void
    {
        // Implementado en la Fase 5 (portal del paciente).
    }
}
