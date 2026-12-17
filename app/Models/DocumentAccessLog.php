<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro de cada visualización o descarga de un documento clínico. */
class DocumentAccessLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['document_type', 'document_id', 'patient_id', 'user_id', 'patient_account_id', 'action', 'ip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function log(Model $document, string $action, ?int $patientId, ?int $userId = null, ?int $accountId = null): void
    {
        static::create([
            'document_type' => class_basename($document), 'document_id' => $document->getKey(), 'patient_id' => $patientId,
            'user_id' => $userId, 'patient_account_id' => $accountId, 'action' => $action, 'ip' => request()?->ip(),
        ]);
    }
}
