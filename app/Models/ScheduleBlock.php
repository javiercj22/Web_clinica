<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Día(s) sin atención: de un profesional o, si professional_id es null, de todo el centro. */
class ScheduleBlock extends Model
{
    protected $fillable = ['professional_id', 'starts_on', 'ends_on', 'reason'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }
}
