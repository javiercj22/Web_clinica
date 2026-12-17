<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Promotion;
use App\Models\Specialty;
use App\Support\DashboardActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $now = CarbonImmutable::now();
        $user = auth()->user();
        $canAppointments = $user->canAccessModule('citas');
        $canMessages = $user->canAccessModule('mensajes');
        $months = (int) (request()->validate(['meses' => 'sometimes|integer|in:1,3,6,12'])['meses'] ?? 6);
        $activity = DashboardActivity::forUser($user, $months);
        $last30 = AppointmentRequest::visibleTo($user)->where('created_at', '>=', $now->subDays(30));
        $prev30 = AppointmentRequest::visibleTo($user)->whereBetween('created_at', [$now->subDays(60), $now->subDays(30)])->count();
        $current30 = (clone $last30)->count();
        $byStatus = AppointmentRequest::visibleTo($user)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // Últimas 8 semanas (lunes a domingo)
        $weeks = collect(range(7, 0))->map(fn ($i) => $now->startOfWeek()->subWeeks($i));
        $days = AppointmentRequest::visibleTo($user)->where('created_at', '>=', $weeks->first())
            ->selectRaw("substr(created_at,1,10) as day, count(*) as total, sum(case when status='confirmed' then 1 else 0 end) as confirmed")
            ->groupBy('day')->get()->groupBy(fn ($row) => CarbonImmutable::parse($row->day)->startOfWeek()->toDateString());
        $weekly = [
            'labels' => $weeks->map(fn ($w) => $w->isoFormat('D MMM'))->all(),
            'requests' => $weeks->map(fn ($w) => $days->get($w->toDateString(), collect())->sum('total'))->all(),
            'confirmed' => $weeks->map(fn ($w) => $days->get($w->toDateString(), collect())->sum('confirmed'))->all(),
        ];

        $trend = $prev30 > 0 ? (int) round(($current30 - $prev30) / $prev30 * 100) : null;

        if (! $canAppointments) {
            // Sin permiso de citas: no se exponen cifras ni datos de pacientes.
            $current30 = '—';
            $trend = null;
            $byStatus = collect();
            $weekly = ['labels' => $weekly['labels'], 'requests' => array_fill(0, 8, 0), 'confirmed' => array_fill(0, 8, 0)];
        }

        // Visitas anónimas (sin cookies): últimos 30 días frente a los 30 anteriores.
        $views = fn ($from, $to) => (int) DB::table('page_views')->whereBetween('day', [$from->toDateString(), $to->toDateString()])->sum('views');
        $visits30 = $views($now->subDays(29), $now);
        $visitsPrev = $views($now->subDays(59), $now->subDays(30));
        $visitTrend = $visitsPrev > 0 ? (int) round(($visits30 - $visitsPrev) / $visitsPrev * 100) : null;

        return view('admin.dashboard', [
            'doctor' => \App\Support\DoctorDashboard::for($user),
            'activity' => $activity,
            'canAppointments' => $canAppointments,
            'content' => [
                'Especialidades' => Specialty::where('is_active', true)->count(),
                'Profesionales activos' => Professional::where('is_active', true)->count(),
                'Promociones vigentes' => Promotion::current()->count(),
                'Artículos publicados' => Post::published()->count(),
            ],
            'stats' => [
                'kpis' => [
                    ['label' => 'Visitas al sitio', 'value' => number_format($visits30, 0, ',', '.'), 'hint' => 'Últimos 30 días · anónimas', 'icon' => 'eye'] + ($visitTrend !== null ? ['trend' => ($visitTrend >= 0 ? '+' : '').$visitTrend.'%'] : []),
                    ['label' => 'Solicitudes de cita', 'value' => $current30, 'hint' => 'Últimos 30 días', 'icon' => 'calendar-check'] + ($trend !== null ? ['trend' => ($trend >= 0 ? '+' : '').$trend.'%'] : []),
                    ['label' => 'Pendientes de confirmar', 'value' => $canAppointments ? ($byStatus['pending'] ?? 0) : '—', 'hint' => 'Requieren gestión', 'icon' => 'clock'] + ($canAppointments ? ['href' => route('admin.module', 'citas').'?status=pending'] : []),
                    ['label' => 'Mensajes nuevos', 'value' => $canMessages ? ContactMessage::where('status', 'new')->count() : '—', 'hint' => 'Formulario de contacto', 'icon' => 'inbox'] + ($canMessages ? ['href' => route('admin.module', 'mensajes')] : []),
                ],
                'weekly' => $weekly,
                'status' => collect(AppointmentRequest::STATUSES)->mapWithKeys(fn ($s, $k) => [$s['label'] => (int) ($byStatus[$k] ?? 0)])->all(),
                'top' => ! $canAppointments ? [] : AppointmentRequest::visibleTo($user)->join('specialties', 'specialties.id', '=', 'appointment_requests.specialty_id')
                    ->where('appointment_requests.created_at', '>=', $now->subDays(90))
                    ->selectRaw('specialties.name, count(*) as total')->groupBy('specialties.name')
                    ->orderByDesc('total')->limit(5)->pluck('total', 'name')->all(),
            ],
            'requests' => $canAppointments ? AppointmentRequest::visibleTo($user)->with('specialty:id,name')->latest()->take(6)->get() : collect(),
        ]);
    }
}
