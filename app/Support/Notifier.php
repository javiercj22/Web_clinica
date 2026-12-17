<?php

namespace App\Support;

use App\Mail\NoticeMail;
use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Models\LabOrderItem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Los mensajes externos remiten al entorno privado correspondiente.
 * Un fallo de correo nunca interrumpe la solicitud: se registra y se continúa.
 */
class Notifier
{
    /** Correo del centro que recibe los avisos (Configuración → Avisos por correo; si no, el correo de contacto). */
    public static function clinicAddress(): ?string
    {
        return config('clinic.notifications.email') ?: config('clinic.contact.email');
    }

    public static function newAppointment(AppointmentRequest $a): void
    {
        if ($to = self::clinicAddress()) {
            self::send($to, new NoticeMail(
                subjectLine: 'Novedades en el panel',
                heading: 'Tienes información disponible',
                actionText: 'Abrir el panel',
                actionUrl: route('admin.module', 'citas'),
            ));
        }
        if ($a->patient_email) {
            self::portalUpdate($a->patient_email);
        }
    }

    public static function appointmentStatus(AppointmentRequest $a, string $status): void
    {
        if (! $a->patient_id && $a->patient_email && in_array($status, ['confirmed', 'rescheduled', 'cancelled'], true)) {
            self::portalUpdate($a->patient_email);
        }
    }

    private static function portalUpdate(string $email): void
    {
        self::send($email, new NoticeMail(
            subjectLine: 'Novedades del centro',
            heading: 'Consulta las novedades de tu solicitud',
            lines: ['Si ya activaste tu cuenta, ingresa al portal privado. Si aún no tienes acceso, comunícate con recepción.'],
            actionText: 'Ingresar al portal',
            actionUrl: route('portal.dashboard'),
        ));
    }

    /**
     * Resultado publicado: aviso al paciente SIN información clínica (ni examen ni valores), sólo que hay
     * información disponible en su portal privado. Canal interno (portal) + correo, si tiene cuenta activa.
     */
    public static function resultPublished(LabOrderItem $item): void
    {
        PatientNotifier::resultsAvailable($item->order->patient, $item->order->code);
    }

    public static function newContactMessage(ContactMessage $m): void
    {
        if ($to = self::clinicAddress()) {
            self::send($to, new NoticeMail(
                subjectLine: 'Nuevo mensaje de contacto',
                heading: 'Nuevo mensaje desde el sitio web',
                lines: ['Tienes un mensaje nuevo en la bandeja de Mensajes de contacto.'],
                actionText: 'Leer en el panel',
                actionUrl: route('admin.module', ['module' => 'mensajes']),
                footnote: 'Por privacidad, el contenido y los datos del remitente sólo se muestran en el panel.',
            ));
        }
    }

    private static function send(string $to, NoticeMail $mail): void
    {
        try {
            Mail::to($to)->queue($mail);
        } catch (Throwable $e) {
            Log::warning('No se pudo encolar un aviso por correo.', ['error' => $e::class]);
        }
    }
}
