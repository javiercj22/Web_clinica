<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    protected $fillable = ['title', 'area', 'image', 'is_active', 'is_demo', 'sort'];

    protected $casts = ['is_active' => 'boolean', 'is_demo' => 'boolean'];

    /** Imágenes visibles en el sitio, en el orden definido en el panel. */
    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
