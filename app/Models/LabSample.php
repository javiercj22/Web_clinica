<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Muestra recibida para una orden. Puede rechazarse con motivo (los exámenes vuelven a "Registrado"). */
class LabSample extends Model
{
    public const STATUSES = ['received' => 'Recibida', 'rejected' => 'Rechazada'];

    protected $fillable = ['code', 'lab_order_id', 'sample_type', 'received_at', 'received_by', 'status', 'rejection_reason', 'notes'];

    protected function casts(): array
    {
        return ['received_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->code ??= 'TMP-'.Str::random(12));
        static::created(function (self $s) {
            if (str_starts_with($s->code, 'TMP-')) {
                $s->code = 'MU-'.str_pad((string) $s->id, 6, '0', STR_PAD_LEFT);
                $s->saveQuietly();
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class);
    }
}
