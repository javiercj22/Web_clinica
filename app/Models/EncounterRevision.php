<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Versión anterior de una atención cerrada, guardada (cifrada) al corregirla. Nunca se edita ni se borra. */
class EncounterRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['medical_encounter_id', 'version', 'user_id', 'reason', 'snapshot'];

    protected $hidden = ['snapshot'];

    protected function casts(): array
    {
        return ['snapshot' => 'encrypted:array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
