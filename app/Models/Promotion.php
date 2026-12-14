<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    protected $fillable = ['specialty_id', 'title', 'summary', 'image', 'price', 'starts_at', 'ends_at', 'is_active', 'is_demo'];

    protected $casts = ['starts_at' => 'date', 'ends_at' => 'date', 'price' => 'decimal:2', 'is_active' => 'boolean', 'is_demo' => 'boolean'];

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class);
    }

    /** Promociones activas dentro de su vigencia (o sin fechas definidas). */
    public function scopeCurrent(Builder $q): Builder
    {
        $today = now()->toDateString();

        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhereDate('starts_at', '<=', $today))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today));
    }
}
