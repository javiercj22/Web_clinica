<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    public const STATUSES = [
        'new' => ['label' => 'Nuevo', 'class' => 'bg-brand-100 text-brand-900 dark:bg-brand-400/15 dark:text-brand-300'],
        'read' => ['label' => 'Leído', 'class' => 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300'],
        'archived' => ['label' => 'Archivado', 'class' => 'bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400'],
    ];

    protected $fillable = ['name', 'email', 'subject', 'message', 'status', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];
}
