<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Datos FICTICIOS para las interfaces de gestión clínica e interoperabilidad.
 *
 * - No representan pacientes, profesionales ni atenciones reales.
 * - No se almacenan en la base de datos: se generan en memoria de forma determinista.
 * - Los códigos CIE-10 son ejemplos de la clasificación pública de la OMS,
 *   usados sólo para ilustrar el formato del campo.
 */
class ClinicalDemo
{
    public const PATIENT_STATUSES = [
        'active' => ['label' => 'Registro completo', 'class' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300'],
        'incomplete' => ['label' => 'Datos incompletos', 'class' => 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300'],
        'inactive' => ['label' => 'Inactivo', 'class' => 'bg-slate-200 text-slate-700 dark:bg-white/10 dark:text-slate-300'],
    ];

    public const ENCOUNTER_STATUSES = [
        'draft' => ['label' => 'Borrador', 'class' => 'bg-slate-200 text-slate-700 dark:bg-white/10 dark:text-slate-300'],
        'in_progress' => ['label' => 'En curso', 'class' => 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300'],
        'closed' => ['label' => 'Cerrada', 'class' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300'],
        'review' => ['label' => 'Por revisar', 'class' => 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300'],
    ];

    public const ENCOUNTER_TYPES = ['Primera consulta', 'Control / seguimiento', 'Procedimiento', 'Atención preventiva'];

    public const SPECIALTIES = ['Medicina general', 'Odontología', 'Pediatría', 'Salud de la mujer', 'Traumatología', 'Salud mental', 'Laboratorio clínico'];

    /** Ejemplos de códigos CIE-10 (clasificación pública) para ilustrar el campo. */
    public const ICD10 = [
        ['Z00.0', 'Examen médico general'],
        ['J06.9', 'Infección aguda de las vías respiratorias superiores, no especificada'],
        ['K02.9', 'Caries dental, no especificada'],
        ['I10', 'Hipertensión esencial (primaria)'],
        ['M54.5', 'Lumbago no especificado'],
        ['Z01.4', 'Examen ginecológico (general) (de rutina)'],
        ['F41.1', 'Trastorno de ansiedad generalizada'],
        ['Z00.1', 'Control de salud de rutina del niño'],
    ];

    public static function patients(): array
    {
        $statuses = ['active', 'active', 'incomplete', 'active', 'inactive', 'active', 'incomplete', 'active', 'active', 'active', 'incomplete', 'active', 'inactive', 'active'];
        $groups = ['0–11 años', '12–17 años', '18–39 años', '40–64 años', '65+ años'];

        return collect(range(1, 14))->map(fn ($i) => [
            'code' => 'PAC-DEMO-'.str_pad($i, 4, '0', STR_PAD_LEFT),
            'name' => 'Paciente demo '.str_pad($i, 2, '0', STR_PAD_LEFT),
            'initials' => 'P'.str_pad($i, 2, '0', STR_PAD_LEFT),
            'age_group' => $groups[$i % 5],
            'sex' => $i % 2 ? 'Femenino' : 'Masculino',
            'specialty' => self::SPECIALTIES[$i % count(self::SPECIALTIES)],
            'last_visit' => self::date(-$i * 3),
            'encounters' => ($i * 7) % 6 + 1,
            'appointments' => ($i * 5) % 4 + 1,
            'status' => $statuses[$i - 1],
        ])->all();
    }

    public static function encounters(): array
    {
        $statuses = ['closed', 'closed', 'in_progress', 'review', 'closed', 'draft', 'closed', 'closed', 'review', 'closed', 'in_progress', 'closed'];
        $reasons = ['Control general anual', 'Malestar respiratorio de 3 días', 'Dolor dental localizado', 'Control de presión arterial', 'Dolor lumbar al esfuerzo', 'Control preventivo', 'Seguimiento emocional', 'Control de niño sano'];

        return collect(range(1, 12))->map(function ($i) use ($statuses, $reasons) {
            $dx = self::ICD10[$i % count(self::ICD10)];

            return [
                'code' => 'AT-DEMO-'.str_pad(200 + $i, 5, '0', STR_PAD_LEFT),
                'patient' => 'Paciente demo '.str_pad(($i % 14) + 1, 2, '0', STR_PAD_LEFT),
                'patient_code' => 'PAC-DEMO-'.str_pad(($i % 14) + 1, 4, '0', STR_PAD_LEFT),
                'professional' => 'Profesional '.str_pad(($i % 6) + 1, 2, '0', STR_PAD_LEFT),
                'specialty' => self::SPECIALTIES[$i % count(self::SPECIALTIES)],
                'datetime' => self::date(-intdiv($i, 2), 'ddd D MMM · HH:mm', 8 + $i % 9),
                'type' => self::ENCOUNTER_TYPES[$i % 4],
                'reason' => $reasons[$i % count($reasons)],
                'vitals' => ['PA' => (110 + $i % 4 * 5).'/'.(70 + $i % 3 * 5).' mmHg', 'FC' => (68 + $i % 5 * 3).' lpm', 'Temp.' => '36.'.($i % 6 + 3).' °C', 'SpO₂' => (96 + $i % 3).' %', 'Peso' => (54 + $i * 2).' kg', 'Talla' => (152 + $i * 2).' cm'],
                'icd10' => $dx[0],
                'diagnosis' => $dx[1],
                'notes' => 'Observación de ejemplo para ilustrar el campo.',
                'status' => $statuses[$i - 1],
            ];
        })->all();
    }

    /** Historial de atenciones/citas de un paciente (ficha). */
    public static function patientTimeline(): array
    {
        return [
            ['type' => 'encounter', 'title' => 'Atención · Control / seguimiento', 'meta' => 'Medicina general · Profesional 02', 'date' => self::date(-3)],
            ['type' => 'appointment', 'title' => 'Cita confirmada', 'meta' => 'Laboratorio clínico', 'date' => self::date(-10)],
            ['type' => 'encounter', 'title' => 'Atención · Primera consulta', 'meta' => 'Medicina general · Profesional 02', 'date' => self::date(-24)],
            ['type' => 'appointment', 'title' => 'Solicitud de cita recibida', 'meta' => 'Sitio web', 'date' => self::date(-26)],
        ];
    }

    public static function reports(): array
    {
        return [
            'kpis' => [
                ['label' => 'Atenciones registradas', 'value' => '312', 'hint' => 'Periodo seleccionado · ejemplo', 'icon' => 'clipboard-plus'],
                ['label' => 'Pacientes atendidos', 'value' => '204', 'hint' => 'Únicos · ejemplo', 'icon' => 'contact-round'],
                ['label' => 'Promedio diario', 'value' => '10,4', 'hint' => 'Atenciones / día · ejemplo', 'icon' => 'activity'],
                ['label' => 'Reportes pendientes', 'value' => '3', 'hint' => 'Por procesar · ejemplo', 'icon' => 'hourglass'],
            ],
            'monthly' => ['labels' => ['Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'], 'first' => [92, 104, 98, 121, 117, 109], 'followup' => [61, 70, 75, 82, 88, 94]],
            'by_specialty' => ['Medicina general' => 96, 'Odontología' => 64, 'Pediatría' => 48, 'Salud de la mujer' => 37, 'Traumatología' => 29, 'Salud mental' => 21, 'Laboratorio clínico' => 17],
            'by_professional' => collect(range(1, 6))->mapWithKeys(fn ($i) => ['Profesional '.str_pad($i, 2, '0', STR_PAD_LEFT) => [72, 58, 51, 47, 44, 40][$i - 1]])->all(),
            'by_type' => array_combine(self::ENCOUNTER_TYPES, [118, 104, 39, 51]),
            'pending' => [
                ['REP-DEMO-014', 'Atenciones por especialidad', 'Noviembre 2026', 'Por procesar'],
                ['REP-DEMO-015', 'Pacientes atendidos', 'Noviembre 2026', 'Por procesar'],
                ['REP-DEMO-016', 'Morbilidad por CIE-10', 'Noviembre 2026', 'Requiere validación'],
            ],
            'history' => [
                ['REP-DEMO-011', 'Atenciones por especialidad', 'Octubre 2026', 'Generado (local)', 'Administrador'],
                ['REP-DEMO-012', 'Atenciones por profesional', 'Octubre 2026', 'Generado (local)', 'Administrador'],
                ['REP-DEMO-013', 'Pacientes atendidos', 'Octubre 2026', 'Generado (local)', 'Administrador'],
                ['REP-DEMO-008', 'Atenciones por especialidad', 'Septiembre 2026', 'Generado (local)', 'Administrador'],
            ],
        ];
    }

    /** Datos del módulo PRAS. Nunca simulan envíos exitosos. */
    public static function pras(): array
    {
        return [
            'queue' => collect(self::encounters())->where('status', 'closed')->take(6)->map(fn ($e) => [
                'code' => $e['code'], 'patient_code' => $e['patient_code'], 'specialty' => $e['specialty'], 'date' => $e['datetime'], 'icd10' => $e['icd10'],
            ])->values()->all(),
            'checks' => [
                ['Documentación técnica oficial del PRAS', 'Pendiente', 'Debe obtenerse a través de los canales oficiales del MSP.'],
                ['Autorización del Ministerio de Salud Pública', 'Pendiente', 'Requisito previo a cualquier desarrollo de conexión.'],
                ['Código / registro oficial del establecimiento', 'Pendiente', 'Lo proporciona el centro médico.'],
                ['Mecanismo de autenticación oficial', 'Pendiente', 'Definido exclusivamente por el MSP.'],
                ['Formato y catálogos de intercambio', 'Pendiente', 'Por confirmar en la especificación oficial.'],
                ['Validación de campos con profesionales médicos', 'Pendiente', 'Revisión clínica de la propuesta de atención.'],
                ['Evaluación de protección de datos personales', 'Pendiente', 'Conforme a la normativa ecuatoriana vigente.'],
            ],
            'activity' => [
                ['icon' => 'shield-check', 'text' => 'Conector de interoperabilidad configurado en modo bloqueado (sin envíos).', 'who' => 'Sistema', 'when' => self::date(0, 'D MMM · HH:mm', 9)],
                ['icon' => 'eye', 'text' => 'Consulta del estado de integración PRAS.', 'who' => 'Administrador (demo)', 'when' => self::date(0, 'D MMM · HH:mm', 10)],
                ['icon' => 'list-checks', 'text' => '6 atenciones de ejemplo marcadas como candidatas para un envío futuro.', 'who' => 'Sistema (demo)', 'when' => self::date(-1, 'D MMM · HH:mm', 16)],
                ['icon' => 'octagon-x', 'text' => 'Intento de sincronización rechazado localmente: integración no configurada.', 'who' => 'Sistema (demo)', 'when' => self::date(-1, 'D MMM · HH:mm', 16)],
            ],
            'errors' => [
                ['CFG-001', 'Integración no autorizada', 'No existe autorización oficial registrada. El envío se bloquea antes de salir del sistema.', 'Bloqueo de configuración'],
                ['CFG-002', 'Endpoint no definido', 'No se ha cargado ningún destino oficial.', 'Bloqueo de configuración'],
                ['VAL-101', 'Ejemplo: campo obligatorio ausente', 'Ilustra cómo se mostraría una validación local antes de un envío futuro (p. ej. CIE-10 vacío).', 'Validación local (ejemplo)'],
            ],
        ];
    }

    private static function date(int $days, string $format = 'D MMM YYYY', int $hour = 9): string
    {
        return CarbonImmutable::now('America/Guayaquil')->startOfDay()->addDays($days)->setHour($hour)->setMinute(($hour * 7) % 4 * 15)->isoFormat($format);
    }
}
