<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Examen del catálogo de laboratorio. */
class LabExam extends Model
{
    public const CATEGORIES = ['hematologia' => 'Hematología', 'bioquimica' => 'Bioquímica', 'inmunologia' => 'Inmunología', 'microbiologia' => 'Microbiología',
        'uroanalisis' => 'Uroanálisis', 'coprologia' => 'Coprología', 'hormonas' => 'Hormonas', 'otros' => 'Otros'];

    public const SAMPLE_TYPES = ['sangre_total' => 'Sangre total', 'suero' => 'Suero', 'plasma' => 'Plasma', 'orina' => 'Orina', 'heces' => 'Heces',
        'hisopado' => 'Hisopado', 'esputo' => 'Esputo', 'otra' => 'Otra'];

    protected $fillable = ['code', 'name', 'category', 'description', 'sample_type', 'preparation', 'turnaround_hours', 'price', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price' => 'decimal:2', 'turnaround_hours' => 'integer'];
    }

    public function sampleLabel(): string
    {
        return self::SAMPLE_TYPES[$this->sample_type] ?? $this->sample_type;
    }
}
