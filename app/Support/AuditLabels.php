<?php

namespace App\Support;

/** Etiquetas legibles de la bitácora (acciones y tipos de registro). */
class AuditLabels
{
    public const ACTIONS = [
        'login' => 'Inicio de sesión', 'logout' => 'Cierre de sesión', 'login_failed' => 'Acceso fallido',
        'created' => 'Creó', 'updated' => 'Editó', 'deleted' => 'Eliminó', 'toggled' => 'Cambió estado', 'viewed' => 'Consultó',
        'downloaded' => 'Descargó', 'linked' => 'Vinculó', 'duplicate_override' => 'Confirmó no duplicado',
        'status:confirmed' => 'Confirmó cita', 'status:rescheduled' => 'Reprogramó cita', 'status:cancelled' => 'Canceló cita',
        'status:attended' => 'Cita atendida', 'status:no_show' => 'Inasistencia',
        '2fa_enabled' => 'Activó 2FA', '2fa_disabled' => 'Desactivó 2FA', '2fa_failed' => 'Código 2FA incorrecto', '2fa_reset' => 'Restableció 2FA', '2fa_recovery_used' => 'Usó código de recuperación',
        'retention' => 'Conservación de datos', 'break_glass' => 'Acceso excepcional',
        'encounter_closed' => 'Cerró atención', 'encounter_amended' => 'Corrigió atención',
        'lab:registered' => 'Orden registrada', 'lab:sample_received' => 'Muestra recibida', 'lab:processing' => 'En procesamiento', 'lab:pending_validation' => 'Pendiente de validación',
        'lab:validated' => 'Validó resultado', 'lab:published' => 'Publicó resultado', 'lab:cancelled' => 'Canceló examen', 'lab:revoked' => 'Revocó resultado',
        'sample_rejected' => 'Rechazó muestra', 'document_uploaded' => 'Cargó documento',
        'portal_invited' => 'Invitó al portal', 'portal_activated' => 'Activó portal', 'portal_login' => 'Ingreso al portal', 'portal_login_failed' => 'Ingreso fallido al portal',
        'report_exported' => 'Exportó reporte', 'appointment:reminder' => 'Encoló recordatorio', 'portal:notice' => 'Encoló aviso administrativo',
    ];

    public const SUBJECTS = [
        'Specialty' => 'Especialidad', 'Professional' => 'Profesional', 'Promotion' => 'Campaña', 'Post' => 'Artículo', 'Faq' => 'Pregunta',
        'GalleryImage' => 'Fotografía', 'User' => 'Usuario', 'AppointmentRequest' => 'Cita', 'ContactMessage' => 'Mensaje', 'Service' => 'Servicio',
        'ScheduleBlock' => 'Bloqueo', 'Patient' => 'Paciente', 'MedicalEncounter' => 'Atención', 'PatientDocument' => 'Documento',
        'LabExam' => 'Examen', 'LabOrder' => 'Orden', 'LabOrderItem' => 'Examen de orden', 'LabSample' => 'Muestra', 'LabResultDocument' => 'Informe',
        'PatientAccount' => 'Cuenta del portal',
    ];

    public static function action(?string $a): string
    {
        return self::ACTIONS[$a] ?? (string) $a;
    }

    public static function subject(?string $s): string
    {
        return $s ? (self::SUBJECTS[$s] ?? $s) : 'Sistema';
    }
}
