<?php

namespace App\Interoperability\Mappers;

/**
 * Esqueleto de mapeo de una atención interna a una estructura de intercambio.
 *
 * Los nombres de campos son PROVISIONALES e inspirados conceptualmente en
 * recursos FHIR (Patient, Encounter, Condition, Observation). No representan
 * el formato oficial del PRAS, que deberá incorporarse cuando exista
 * documentación técnica oficial.
 */
final class EncounterMapper
{
    public function toExchangeDraft(array $encounter): array
    {
        return [
            '_note' => 'Borrador conceptual · no corresponde a un formato oficial',
            'encounter' => [
                'identifier' => $encounter['code'] ?? null,
                'period_start' => $encounter['datetime'] ?? null,
                'class' => $encounter['type'] ?? null,
                'reason' => $encounter['reason'] ?? null,
                'status' => $encounter['status'] ?? null,
            ],
            'patient_reference' => $encounter['patient_code'] ?? null,   // Nunca datos identificativos en claro.
            'practitioner_reference' => $encounter['professional'] ?? null,
            'condition' => [
                'system' => 'CIE-10',
                'code' => $encounter['icd10'] ?? null,
            ],
        ];
    }
}
