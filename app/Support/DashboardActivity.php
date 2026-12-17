<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\Patient;
use App\Models\User;

class DashboardActivity
{
    public static function forUser(User $user, int $months): array
    {
        $start = today()->startOfMonth()->subMonths($months - 1);
        $end = today()->startOfMonth()->addMonth();
        $series = $metrics = [];
        $specialties = collect();
        $monthly = function ($query, $date) use ($start, $end, $months) {
            $query->where($date, '>=', $start->toDateString())->where($date, '<', $end->toDateString());
            $counts = (clone $query)->selectRaw("substr($date,1,7) as mes, count(*) as total")->groupBy('mes')->pluck('total', 'mes');

            return collect(range(0, $months - 1))->mapWithKeys(function ($i) use ($counts, $start) {
                $month = $start->copy()->addMonths($i);

                return [$month->isoFormat('MMM YY') => (int) ($counts[$month->format('Y-m')] ?? 0)];
            });
        };
        if ($user->isAdmin() || $user->role === 'recepcion') {
            $metrics['Pacientes · total histórico'] = Patient::count();
            $metrics['Profesionales activos'] = \App\Models\Professional::where('is_active', true)->count();
        }
        if ($user->canAccessModule('citas')) {
            $appointments = AppointmentRequest::visibleTo($user);
            $series['Citas'] = $monthly($appointments, 'preferred_date');
            $states = $appointments->reorder()->selectRaw('status,count(*) as cantidad')->groupBy('status')->pluck('cantidad', 'status');
            $metrics['Citas programadas'] = ($states['confirmed'] ?? 0) + ($states['rescheduled'] ?? 0);
            $metrics['Citas atendidas'] = $states['attended'] ?? 0;
            $metrics['Citas canceladas'] = $states['cancelled'] ?? 0;
        }
        if ($user->isAdmin() || $user->canAccessModule('atenciones')) {
            $visits = ActivityReport::encounters($user);
            $series['Atenciones'] = $monthly($visits, 'attended_at');
            $metrics['Atenciones cerradas'] = $series['Atenciones']->sum();
            $specialties = $visits->leftJoin('specialties', 'specialties.id', '=', 'medical_encounters.specialty_id')
                ->selectRaw('specialties.name,count(*) as cantidad')->groupBy('specialties.name')->orderByDesc('cantidad')->pluck('cantidad', 'name');
        }
        if ($user->canAccessModule('ordenes')) {
            $orders = ActivityReport::orders($user);
            $series['Órdenes'] = $monthly($orders, 'requested_at');
            $metrics['Órdenes de laboratorio'] = $series['Órdenes']->sum();
            if ($user->canAccessModule('resultados')) {
                $items = $orders->join('lab_order_items as i', 'i.lab_order_id', '=', 'lab_orders.id')
                    ->selectRaw('i.status,count(*) as cantidad')->groupBy('i.status')->pluck('cantidad', 'i.status');
                $metrics['En procesamiento'] = $items['processing'] ?? 0;
                $metrics['Pendientes de validación'] = $items['pending_validation'] ?? 0;
                $metrics['Resultados disponibles'] = $items['published'] ?? 0;
            }
        }

        return compact('metrics','series','specialties','months');
    }
}
