<?php

namespace App\Models;

use App\Mail\NoticeMail;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

/**
 * Cuenta del portal privado de un paciente (separada de las cuentas del personal).
 * Se crea por invitación del centro tras verificar la identidad en persona; se activa con el enlace
 * enviado al correo + documento y fecha de nacimiento + contraseña nueva.
 */
class PatientAccount extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['patient_id', 'email', 'password', 'email_verified_at', 'activated_at', 'activation_token_hash', 'activation_expires_at',
        'activation_attempts', 'invited_by', 'pending_email', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'activation_token_hash'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'activation_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function isUsable(): bool
    {
        return $this->is_active && $this->activated_at !== null && $this->patient?->status === 'active';
    }

    /** Pacientes cuya información puede consultar: el propio y los representados con verificación vigente. */
    public function accessiblePatientIds(): array
    {
        $wards = PatientGuardian::where('guardian_patient_id', $this->patient_id)->whereNotNull('verified_at')->whereNull('revoked_at')->whereHas('ward', fn ($q) => $q->where('status', 'active'))->pluck('ward_patient_id')->all();

        return array_values(array_unique([$this->patient_id, ...$wards]));
    }

    /** Recuperación de contraseña con un mensaje propio (sin datos clínicos). */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->queue(new NoticeMail(
            subjectLine: 'Restablece tu contraseña del portal',
            heading: 'Restablecer contraseña',
            lines: ['Recibimos una solicitud para restablecer la contraseña de tu portal del paciente. El enlace vence en 30 minutos.'],
            actionText: 'Crear una contraseña nueva',
            actionUrl: route('portal.password.reset', ['token' => $token, 'email' => $this->email]),
            footnote: 'Si no lo solicitaste, ignora este mensaje: tu contraseña no cambiará.',
        ));
    }
}
