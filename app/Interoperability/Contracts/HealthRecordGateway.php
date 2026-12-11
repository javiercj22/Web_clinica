<?php

namespace App\Interoperability\Contracts;

use App\Interoperability\SyncResult;

/**
 * Contrato para futuros conectores de interoperabilidad sanitaria
 * (p. ej. PRAS del MSP, servidores HL7/FHIR).
 *
 * Una implementación real sólo podrá crearse a partir de la
 * documentación técnica oficial y con autorización del MSP.
 */
interface HealthRecordGateway
{
    /** Identificador legible del destino (p. ej. "PRAS · MSP Ecuador"). */
    public function name(): string;

    /** Indica si el conector está autorizado y configurado oficialmente. */
    public function isConfigured(): bool;

    /** Envía un lote de atenciones ya mapeadas al formato oficial. */
    public function submit(array $records): SyncResult;
}
