<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Versión de un informe de laboratorio (PDF privado). Las correcciones crean una versión nueva; nada se borra. */
class LabResultDocument extends Model
{
    public const STATUSES = ['active' => 'Vigente', 'superseded' => 'Sustituida', 'revoked' => 'Revocada'];

    protected $fillable = ['lab_order_item_id', 'version', 'status', 'path', 'original_name', 'mime', 'size', 'sha256', 'issued_at', 'uploaded_by',
        'correction_reason', 'revoked_by', 'revoked_at', 'revoke_reason'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['issued_at' => 'date', 'revoked_at' => 'datetime'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(LabOrderItem::class, 'lab_order_item_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function downloadName(): string
    {
        $item = $this->item;

        return $item->order->code.'_'.$item->exam->code.'_v'.$this->version.'.pdf';
    }
}
