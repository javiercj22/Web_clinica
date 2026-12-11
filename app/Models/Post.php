<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = ['title', 'slug', 'category', 'excerpt', 'body', 'image', 'reading_minutes', 'published_at', 'is_demo'];

    protected $casts = ['published_at' => 'datetime', 'is_demo' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at');
    }
}
