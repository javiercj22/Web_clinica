<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\Patient;
use App\Models\PatientAccount;
use App\Models\PatientGuardian;
use App\Notifications\PortalNotice;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Avisos al paciente a través del portal (notificación interna + correo).
 * Regla: los mensajes nunca incluyen diagnósticos, resultados ni información clínica sensible.
 * También se avisa a los representantes legales verificados.
 */
class PatientNotifier
{
    /** @return iterable<PatientAccount> cuenta del paciente y de sus representantes verificados */
    private static function recipients(Patient $patient): iterable
    {
        $ids = PatientGuardian::where('ward_patient_id', $patient->id)->whereNotNull('verified_at')->whereNull('revoked_at')->pluck('guardian_patient_id')->push($patient->id);

        return PatientAccount::whereIn('patient_id', $ids)->where('is_active', true)->whereNotNull('activated_at')->whereHas('patient', fn ($q) => $q->where('status', 'active'))->get();
    }

    private static function send(Patient $patient, PortalNotice $notice): bool
    {
        if ($patient->status !== 'active') {
            return false;
        }
        $notice->subjectPatientId = $patient->id;
        $sent = false;
        foreach (self::recipients($patient) as $account) {
            try {
                $account->notify($notice);
                $sent = true;
            } catch (Throwable $e) {
                Log::warning('Aviso al portal no encolado.', ['error' => $e::class]);
            }
        }

        return $sent;
    }

    public static function resultsAvailable(Patient $patient, string $orderCode): void
    {
        self::send($patient, new PortalNotice('result', 'Hay resultados disponibles en tu portal',
            "Hay un resultado nuevo disponible de la orden {$orderCode}.", route('portal.results')));
    }

    public static function appointmentChanged(AppointmentRequest $a, string $status): void
    {
        if (! $a->patient) {
            return;
        }
        $text = [
            'confirmed' => 'Tu cita '.$a->reference.' fue confirmada.',
            'rescheduled' => 'Tu cita '.$a->reference.' cambió de fecha u hora.',
            'cancelled' => 'Tu solicitud de cita '.$a->reference.' fue cancelada.',
        ][$status] ?? null;
        if ($text) {
            self::send($a->patient, new PortalNotice('appointment', 'Novedad en tus citas', $text, route('portal.appointments')));
        }
    }

    public static function appointmentReminder(AppointmentRequest $a): bool
    {
        if ($a->patient) {
            $notice = new PortalNotice('reminder', 'Recordatorio de tu cita', 'Cita programada el '.$a->preferred_date->format('d/m/Y').' a las '.$a->preferred_time.'. Código '.$a->reference.'.', route('portal.appointments'));
            $notice->appointmentId = $a->id;
            $notice->appointmentSlot = $a->reminderSlot();

            return self::send($a->patient, $notice);
        }

        return false;
    }

    public static function documentShared(Patient $patient): void
    {
        self::send($patient, new PortalNotice('document', 'Tienes un documento nuevo', 'El centro habilitó un documento para tu consulta.', route('portal.documents')));
    }

    public static function administrative(Patient $patient, string $title, string $message): bool
    {
        return self::send($patient, new PortalNotice('admin', $title, $message, route('portal.notifications')));
    }
}
