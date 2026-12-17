<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Examen dentro de una orden: su progreso individual, muestra, informe y validación. */
class LabOrderItem extends Model
{
    public const STATUSES = [
        'registered' => ['Registrado', 'bg-slate-200 text-slate-800 dark:bg-slate-400/15 dark:text-slate-300', 'circle-dot'],
        'sample_received' => ['Muestra recibida', 'bg-cyan-100 text-cyan-900 dark:bg-cyan-400/15 dark:text-cyan-300', 'test-tube'],
        'processing' => ['En procesamiento', 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300', 'loader'],
        'pending_validation' => ['Pendiente de validación', 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300', 'hourglass'],
        'validated' => ['Validado', 'bg-indigo-100 text-indigo-900 dark:bg-indigo-400/15 dark:text-indigo-300', 'shield-check'],
        'published' => ['Publicado', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300', 'circle-check'],
        'cancelled' => ['Cancelado', 'bg-rose-100 text-rose-900 dark:bg-rose-400/15 dark:text-rose-300', 'circle-x'],
    ];

    protected $fillable = ['lab_order_id', 'lab_exam_id', 'lab_sample_id', 'status', 'due_at', 'validated_by', 'validated_at', 'published_by', 'published_at', 'cancel_reason'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'validated_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function label(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(LabExam::class, 'lab_exam_id');
    }

    public function sample(): BelongsTo
    {
        return $this->belongsTo(LabSample::class, 'lab_sample_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(LabResultDocument::class)->orderByDesc('version');
    }

    /** Versión vigente del informe (la última no revocada ni sustituida). */
    public function currentDocument(): HasOne
    {
        return $this->hasOne(LabResultDocument::class)->where('lab_result_documents.status', 'active')->latestOfMany('version');
    }

    public function history(): HasMany
    {
        return $this->hasMany(LabStatusChange::class)->latest('id');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
