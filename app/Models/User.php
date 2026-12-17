<?php

namespace App\Models;

use App\Support\Totp;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ADMIN_ROLES = ['superadmin', 'admin'];

    protected $fillable = ['name', 'email', 'password', 'role', 'professional_id', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, self::ADMIN_ROLES, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function roleLabel(): string
    {
        return config("admin.roles.{$this->role}.label", $this->role);
    }

    /** @return array<string, array<int, string>> módulo => acciones */
    public function permissions(): array
    {
        return $this->is_active ? (array) config("admin.roles.{$this->role}.permissions", []) : [];
    }

    /** Permiso concreto: p. ej. hasPermission('resultados', 'publish'). Comprobado en el servidor. */
    public function hasPermission(string $module, string $action = 'view'): bool
    {
        return in_array($action, $this->permissions()[$module] ?? [], true);
    }

    /** Acceso a un módulo del panel (cualquier permiso sobre él, empezando por "view"). */
    public function canAccessModule(string $module): bool
    {
        return $this->hasPermission($module, 'view');
    }

    public function scopeActiveAdmins(Builder $q): Builder
    {
        return $q->whereIn('role', self::ADMIN_ROLES)->where('is_active', true);
    }

    // ---- Verificación en dos pasos (TOTP) ----

    public function requiresTwoFactor(): bool
    {
        return (bool) config('security.two_factor.enforced', true) && (bool) config("admin.roles.{$this->role}.two_factor", false);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Valida un código TOTP o un código de recuperación (de un solo uso). */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (! $this->two_factor_secret) {
            return false;
        }
        if ($step = Totp::verify($this->two_factor_secret, $code, $this->two_factor_last_step)) {
            $this->forceFill(['two_factor_last_step' => $step])->save();

            return true;
        }
        $code = strtoupper(trim($code));
        foreach ((array) $this->two_factor_recovery_codes as $i => $hash) {
            if (strlen($code) >= 10 && Hash::check($code, $hash)) {
                $codes = (array) $this->two_factor_recovery_codes;
                unset($codes[$i]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                AuditLog::record('2fa_recovery_used', $this, 'Código de recuperación utilizado', $this->id);

                return true;
            }
        }

        return false;
    }

    /** Genera 8 códigos de recuperación; se guardan cifrados y con hash, y se muestran una sola vez. */
    public function regenerateRecoveryCodes(): array
    {
        $plain = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();
        $this->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $plain)])->save();

        return $plain;
    }
}
