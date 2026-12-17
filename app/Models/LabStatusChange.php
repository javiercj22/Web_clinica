<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabStatusChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['lab_order_item_id', 'from_status', 'to_status', 'user_id', 'reason'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
