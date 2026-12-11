<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    protected $fillable = ['title', 'area', 'image', 'is_demo', 'sort'];

    protected $casts = ['is_demo' => 'boolean'];
}
