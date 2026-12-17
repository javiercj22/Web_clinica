<?php

namespace App\Support;

use App\Mail\NoticeMail;
use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisos por correo. Principio de minimización: al centro sólo se envía el código y un enlace
 * al panel (los datos personales se consultan allí, tras iniciar sesión); al paciente, sólo su propia cita.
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
        $a->loadMissing('specialty:id,name', 'professional:id,name', 'service:id,name');
        $details = self::appointmentDetails($a);

        if ($to = self::clinicAddress()) {
            self::send($to, new NoticeMail(
                subjectLine: 'Nueva solicitud de cita '.$a->reference,
                heading: 'Nueva solicitud de cita',
                lines: ['Se recibió una solicitud desde el sitio web. Revísala y contacta al paciente para confirmarla.'],
                details: $details,
                actionText: 'Abrir en el panel',
                actionUrl: route('admin.module', ['module' => 'citas', 'q' => $a->reference]),
                footnote: 'Por privacidad, los datos de contacto del paciente sólo se muestran en el panel.',
            ));
        }

        if ($a->patient_email) {
            self::send($a->patient_email, new NoticeMail(
                subjectLine: 'Recibimos tu solicitud de cita '.$a->reference,
                heading: 'Hola, '.self::firstName($a).'. Recibimos tu solicitud',
                lines: ['Tu solicitud todavía **no es una cita confirmada**. Nuestro equipo te contactará por teléfono para confirmar el día y la hora.'],
                details: $details,
                footnote: 'Si no solicitaste esta cita, puedes ignorar este mensaje. Guarda tu código para cualquier consulta.',
            ));
        }
    }

    public static function appointmentStatus(AppointmentRequest $a, string $status): void
    {
        if (! $a->patient_email || ! in_array($status, ['confirmed', 'rescheduled', 'cancelled'], true)) {
            return;
        }
        $a->loadMissing('specialty:id,name', 'professional:id,name', 'service:id,name');
        [$subject, $text] = match ($status) {
            'confirmed' => ['Tu cita está confirmada', 'Tu cita quedó **confirmada**. Te esperamos 10 minutos antes de la hora indicada con tu documento de identidad.'],
            'rescheduled' => ['Tu cita cambió de fecha u hora', 'Tu cita fue **reprogramada**. Estos son los nuevos datos:'],
            'cancelled' => ['Tu solicitud de cita fue cancelada', 'Tu solicitud de cita fue **cancelada**. Si necesitas una nueva cita, puedes solicitarla en nuestro sitio web.'],
        };

        self::send($a->patient_email, new NoticeMail(
            subjectLine: $subject.' · '.$a->reference,
            heading: 'Hola, '.self::firstName($a),
            lines: [$text],
            details: $status === 'cancelled' ? ['Código' => $a->reference] : self::appointmentDetails($a),
            actionText: $status === 'cancelled' ? 'Solicitar una cita' : null,
            actionUrl: $status === 'cancelled' ? route('appointment') : null,
        ));
    }

    /**
     * Resultado publicado: aviso al paciente SIN información clínica (ni examen ni valores), sólo que hay
     * información disponible en su portal privado. Canal interno (portal) + correo, si tiene cuenta activa.
     */
    public static function resultPublished(\App\Models\LabOrderItem $item): void
    {
        \App\Support\PatientNotifier::resultsAvailable($item->order->patient, $item->order->code);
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

    private static function appointmentDetails(AppointmentRequest $a): array
    {
        return array_filter([
            'Código' => $a->reference,
            'Especialidad' => $a->specialty?->name,
            'Servicio' => $a->service?->name,
            'Profesional' => $a->professional?->name ?? 'Sin preferencia',
            'Fecha' => ucfirst($a->preferred_date->locale('es')->isoFormat('dddd D [de] MMMM YYYY')),
            'Hora' => $a->preferred_time,
        ]);
    }

    private static function firstName(AppointmentRequest $a): string
    {
        // Sólo letras: el nombre lo escribe el paciente y el correo se interpreta como Markdown.
        $first = preg_replace('/[^\p{L}\'-]/u', '', (string) strtok(trim($a->patient_name), ' '));

        return mb_substr($first, 0, 40) ?: 'paciente';
    }

    private static function send(string $to, NoticeMail $mail): void
    {
        try {
            Mail::to($to)->queue($mail);
        } catch (Throwable $e) {
            Log::warning('No se pudo encolar un aviso por correo: '.$e->getMessage());
        }
    }
}
