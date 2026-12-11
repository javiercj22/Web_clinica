<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Datos de ejemplo para interfaces que aún no tienen información real.
 * NUNCA representan pacientes ni métricas reales del centro.
 * Los nombres son marcadores genéricos ("Paciente demo 01").
 */
class DemoData
{
    public const STATUSES = [
        'pending' => ['label' => 'Pendiente', 'class' => 'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300'],
        'confirmed' => ['label' => 'Confirmada', 'class' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300'],
        'rescheduled' => ['label' => 'Reprogramada', 'class' => 'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300'],
        'cancelled' => ['label' => 'Cancelada', 'class' => 'bg-rose-100 text-rose-900 dark:bg-rose-400/15 dark:text-rose-300'],
    ];

    public static function dashboard(): array
    {
        return [
            'kpis' => [
                ['label' => 'Visitas al sitio', 'value' => '—', 'hint' => 'Requiere integrar analítica', 'icon' => 'eye'],
                ['label' => 'Solicitudes de cita', 'value' => '48', 'hint' => 'Últimos 30 días · ejemplo', 'icon' => 'calendar-check', 'trend' => '+12%'],
                ['label' => 'Pendientes de confirmar', 'value' => '9', 'hint' => 'Requieren gestión · ejemplo', 'icon' => 'clock'],
                ['label' => 'Mensajes nuevos', 'value' => '5', 'hint' => 'Formulario de contacto · ejemplo', 'icon' => 'inbox'],
            ],
            'weekly' => ['labels' => ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5', 'Sem 6', 'Sem 7', 'Sem 8'], 'requests' => [18, 22, 19, 27, 31, 26, 34, 38], 'confirmed' => [14, 17, 16, 21, 25, 22, 28, 31]],
            'status' => ['Confirmadas' => 31, 'Pendientes' => 9, 'Reprogramadas' => 5, 'Canceladas' => 3],
            'top' => ['Medicina general' => 34, 'Odontología' => 26, 'Pediatría' => 19, 'Laboratorio clínico' => 14, 'Salud de la mujer' => 7],
        ];
    }

    public static function appointments(): array
    {
        $specialties = ['Medicina general', 'Odontología', 'Pediatría', 'Laboratorio clínico', 'Traumatología', 'Salud de la mujer', 'Salud mental', 'Ortodoncia'];
        $statuses = ['pending', 'confirmed', 'pending', 'rescheduled', 'confirmed', 'cancelled', 'confirmed', 'pending', 'confirmed', 'pending', 'confirmed', 'rescheduled'];
        $times = ['08:30', '09:00', '10:15', '11:00', '14:30', '15:00', '16:45', '17:30'];
        $base = CarbonImmutable::now('America/Guayaquil')->startOfDay();

        return collect(range(1, 12))->map(fn ($i) => [
            'code' => 'SOL-'.str_pad(1040 + $i, 5, '0', STR_PAD_LEFT),
            'patient' => 'Paciente demo '.str_pad($i, 2, '0', STR_PAD_LEFT),
            'specialty' => $specialties[$i % count($specialties)],
            'professional' => 'Profesional '.str_pad(($i % 6) + 1, 2, '0', STR_PAD_LEFT),
            'date' => $base->addDays(intdiv($i, 2))->isoFormat('ddd D MMM'),
            'time' => $times[$i % count($times)],
            'status' => $statuses[$i - 1],
            'created' => 'hace '.($i * 2).' h',
        ])->all();
    }

    public static function messages(): array
    {
        return [
            ['Contacto demo 01', 'Consulta sobre horarios', 'hace 1 h', 'Nuevo'],
            ['Contacto demo 02', 'Información de campañas', 'hace 3 h', 'Nuevo'],
            ['Contacto demo 03', 'Consulta sobre laboratorio', 'ayer', 'Respondido'],
            ['Contacto demo 04', 'Ubicación del centro', 'hace 2 días', 'Respondido'],
            ['Contacto demo 05', 'Atención a domicilio', 'hace 3 días', 'Archivado'],
        ];
    }
}
