<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialty extends Model
{
    public const CATEGORIES = [
        'medicina' => 'Medicina y especialidades',
        'odontologia' => 'Odontología',
        'diagnostico' => 'Diagnóstico',
        'cuidado' => 'Cuidado y bienestar',
    ];

    protected $fillable = ['name', 'slug', 'category', 'icon', 'image', 'summary', 'description', 'highlights', 'is_featured', 'is_active', 'is_demo', 'sort'];

    protected $casts = ['highlights' => 'array', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'is_demo' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function professionals(): HasMany
    {
        return $this->hasMany(Professional::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function services(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Service::class);
    }
}
