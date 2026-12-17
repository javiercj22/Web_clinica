<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\MedicalEncounter;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Inicio personalizado del médico: saludo, agenda del día y pendientes propios.
 * Todo se limita a su ficha de profesional (citas visibles, sus atenciones y órdenes visibles para él).
 */
class DoctorDashboard
{
    public static function for(User $user): ?array
    {
        if ($user->role !== 'medico' || ! $user->professional_id) {
            return null;
        }
        $now = CarbonImmutable::now(Availability::TZ);
        $today = $now->toDateString();
        $pro = $user->professional_id;

        $agenda = AppointmentRequest::visibleTo($user)
            ->with(['patient:id,first_name,last_name,record_number,birth_date', 'service:id,name'])
            ->whereDate('preferred_date', $today)->whereIn('status', ['pending', 'confirmed', 'rescheduled', 'attended', 'no_show'])
            ->orderBy('preferred_time')->get();
        // Atención ya iniciada (borrador o cerrada) para cada cita del día.
        $encounters = MedicalEncounter::where('professional_id', $pro)->whereIn('appointment_id', $agenda->pluck('id'))
            ->where(fn ($q) => $q->where('status', 'closed')->orWhere('author_id', $user->id))
            ->get(['id', 'appointment_id', 'status'])->keyBy('appointment_id');
        $next = $agenda->first(fn ($a) => in_array($a->status, ['confirmed', 'rescheduled', 'pending'], true) && $a->preferred_time >= $now->format('H:i'));

        $hour = (int) $now->format('G');

        return [
            'greeting' => $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches'),
            'name' => $user->name,
            'specialty' => $user->professional?->specialty?->name,
            'date' => $now->locale('es')->isoFormat('dddd D [de] MMMM'),
            'agenda' => $agenda,
            'encounters' => $encounters,
            'next' => $next,
            'stats' => [
                'today' => $agenda->whereNotIn('status', ['no_show'])->count(),
                'attended' => $agenda->where('status', 'attended')->count(),
                'drafts' => MedicalEncounter::where('author_id', $user->id)->where('status', 'draft')->count(),
                'followUps' => MedicalEncounter::where('professional_id', $pro)->where('status', 'closed')
                    ->whereBetween('follow_up_date', [$today, $now->addDays(7)->toDateString()])->count(),
            ],
            'followUps' => MedicalEncounter::where('professional_id', $pro)->where('status', 'closed')
                ->whereBetween('follow_up_date', [$today, $now->addDays(7)->toDateString()])
                ->with('patient:id,first_name,last_name,record_number')->orderBy('follow_up_date')->take(5)->get(),
            // Resultados publicados recientemente de órdenes visibles para el médico (sus pacientes).
            'results' => LabOrderItem::where('status', 'published')->where('published_at', '>=', $now->subDays(14))
                ->whereIn('lab_order_id', LabOrder::visibleTo($user)->select('id'))
                ->with(['exam:id,name', 'order:id,code,patient_id', 'order.patient:id,first_name,last_name'])
                ->latest('published_at')->take(5)->get(),
        ];
    }
}
