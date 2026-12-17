<?php

namespace App\Notifications;

use App\Mail\NoticeMail;
use App\Models\AppointmentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Aviso al paciente: notificación interna del portal y, opcionalmente, correo.
 * NUNCA incluye diagnósticos, resultados ni datos clínicos: sólo informa que hay novedades en el portal.
 * Canales extensibles: para WhatsApp bastará con un canal autorizado que reciba el mismo texto genérico.
 */
class PortalNotice extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public const KINDS = ['result' => 'file-check-2', 'appointment' => 'calendar-check', 'reminder' => 'bell-ring', 'admin' => 'megaphone', 'document' => 'file-text'];

    public function __construct(
        public string $kind,
        public string $title,
        public string $message,
        public ?string $url = null,
        public bool $email = true,
    ) {
        $this->afterCommit();
    }

    public ?int $subjectPatientId = null;

    public ?int $appointmentId = null;

    public ?string $appointmentSlot = null;

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if ($this->kind === 'reminder') {
            $appointment = AppointmentRequest::where('patient_id', $this->subjectPatientId)
                ->whereIn('status', ['confirmed', 'rescheduled'])->find($this->appointmentId);
            if (! $appointment || ! $appointment->preferred_date->isTomorrow() ||
                $appointment->reminderSlot() !== $this->appointmentSlot) {
                return false;
            }
        }

        return $notifiable->isUsable()
            && in_array($this->subjectPatientId, $notifiable->accessiblePatientIds(), true)
            && ($channel !== 'mail' || ($notifiable->email && $notifiable->email_verified_at));
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($this->email && $notifiable->email && $notifiable->email_verified_at) {
            $channels[] = 'mail';
        }

        return array_merge($channels, (array) config('clinic.notifications.extra_channels', []));
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }

    public function toMail(object $notifiable): NoticeMail
    {
        return (new NoticeMail(
            subjectLine: 'Novedades en tu portal privado',
            heading: 'Tienes información disponible',
            lines: ['Ingresa a tu portal privado para consultar las novedades.'],
            actionText: 'Ingresar al portal',
            actionUrl: route('portal.dashboard'),
        ))->to($notifiable->email);
    }
}
