<?php

namespace App\Interoperability\Gateways;

use App\Interoperability\Contracts\HealthRecordGateway;
use App\Interoperability\SyncResult;

/**
 * Conector por defecto: NO realiza conexiones de red ni envía datos.
 * Cualquier intento de envío se rechaza explícitamente.
 */
final class DisabledGateway implements HealthRecordGateway
{
    public function name(): string
    {
        return 'PRAS · MSP Ecuador (sin configurar)';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function submit(array $records): SyncResult
    {
        return SyncResult::blocked(config('interoperability.pras.status_label'));
    }
}
