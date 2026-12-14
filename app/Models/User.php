<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function roleLabel(): string
    {
        return config("admin.roles.{$this->role}.label", $this->role);
    }

    /** Permiso de acceso a un módulo del panel según su rol (config/admin.php). */
    public function canAccessModule(string $module): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $modules = config("admin.roles.{$this->role}.modules", []);

        return $modules === '*' || in_array($module, (array) $modules, true);
    }

    public function scopeActiveAdmins(Builder $q): Builder
    {
        return $q->where('role', 'admin')->where('is_active', true);
    }
}
