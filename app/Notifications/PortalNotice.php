<?php

namespace App\Notifications;

use App\Mail\NoticeMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Aviso al paciente: notificación interna del portal y, opcionalmente, correo.
 * NUNCA incluye diagnósticos, resultados ni datos clínicos: sólo informa que hay novedades en el portal.
 * Canales extensibles: para WhatsApp bastará con un canal autorizado que reciba el mismo texto genérico.
 */
class PortalNotice extends Notification implements ShouldQueue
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
            subjectLine: $this->title,
            heading: $this->title,
            lines: [$this->message, 'Por tu privacidad, los detalles sólo están disponibles dentro de tu portal del paciente.'],
            actionText: 'Ingresar al portal',
            actionUrl: $this->url ?? route('portal.dashboard'),
        ))->to($notifiable->email);
    }
}
