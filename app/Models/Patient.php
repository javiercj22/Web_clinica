<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Paciente: entidad central del sistema. Datos administrativos en claro (necesarios para buscar
 * y evitar duplicados); antecedentes médicos cifrados en la base de datos.
 */
class Patient extends Model
{
    public const ID_TYPES = ['cedula' => 'Cédula', 'pasaporte' => 'Pasaporte', 'otro' => 'Otro documento'];

    public const SEXES = ['femenino' => 'Femenino', 'masculino' => 'Masculino', 'otro' => 'Otro', 'no_indica' => 'Prefiere no indicar'];

    public const STATUSES = ['active' => 'Activo', 'inactive' => 'Inactivo'];

    public const BACKGROUND = ['allergies' => 'Alergias', 'personal' => 'Antecedentes personales', 'family' => 'Antecedentes familiares', 'surgical' => 'Antecedentes quirúrgicos', 'medications' => 'Medicación habitual'];

    protected $fillable = ['record_number', 'id_type', 'id_number', 'first_name', 'last_name', 'birth_date', 'sex', 'email', 'phone', 'address', 'city',
        'emergency_name', 'emergency_phone', 'medical_background', 'admin_notes', 'status', 'identity_verified_at', 'identity_verified_by', 'created_by'];

    protected $hidden = ['medical_background'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'identity_verified_at' => 'datetime',
            'medical_background' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Patient $p) {
            $p->search_name = self::normalize($p->last_name.' '.$p->first_name);
            $p->email = $p->email ? mb_strtolower(trim($p->email)) : null;
            $p->phone = $p->phone ? preg_replace('/[^\d+]/', '', $p->phone) : null;
            $p->id_number = strtoupper(preg_replace('/\s+/', '', $p->id_number));
        });
        // N.º de historia correlativo derivado del id (sin condiciones de carrera): HC-000001.
        static::creating(function (Patient $p) {
            $p->record_number ??= 'TMP-'.Str::random(12);
        });
        static::created(function (Patient $p) {
            if (str_starts_with($p->record_number, 'TMP-')) {
                $p->record_number = 'HC-'.str_pad((string) $p->id, 6, '0', STR_PAD_LEFT);
                $p->saveQuietly();
            }
        });
    }

    public static function normalize(string $text): string
    {
        return Str::of(Str::ascii($text))->lower()->replaceMatches('/[^a-z0-9 ]/', '')->squish()->toString();
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    public function maskedId(): string
    {
        $n = (string) $this->id_number;

        return strlen($n) > 4 ? str_repeat('•', strlen($n) - 4).substr($n, -4) : $n;
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $norm = self::normalize($term);
        $id = strtoupper(preg_replace('/\s+/', '', $term));

        return $q->where(fn ($q) => $q
            ->where('search_name', 'like', '%'.$norm.'%')
            ->orWhere('id_number', 'like', $id.'%')
            ->orWhere('record_number', 'like', '%'.$id.'%'));
    }

    /**
     * Posibles duplicados de un paciente nuevo: mismo nombre normalizado y fecha de nacimiento,
     * o mismo teléfono o correo. (El mismo documento ya está prohibido por la restricción única.)
     */
    public static function possibleDuplicates(array $data, ?int $ignoreId = null)
    {
        $name = self::normalize(($data['last_name'] ?? '').' '.($data['first_name'] ?? ''));
        $phone = isset($data['phone']) ? preg_replace('/[^\d+]/', '', (string) $data['phone']) : null;
        $email = isset($data['email']) ? mb_strtolower(trim((string) $data['email'])) : null;

        return self::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($q) use ($name, $data, $phone, $email) {
                $q->where(fn ($q) => $q->where('search_name', $name)->whereDate('birth_date', $data['birth_date'] ?? '1900-01-01'));
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
                if ($email) {
                    $q->orWhere('email', $email);
                }
            })
            ->limit(5)->get();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(AppointmentRequest::class)->latest('preferred_date');
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(MedicalEncounter::class)->latest('attended_at');
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class)->latest();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class)->latest();
    }

    public function activity(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'identity_verified_by');
    }
}
