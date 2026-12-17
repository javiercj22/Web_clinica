<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Models\Professional;
use App\Models\Specialty;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ActivityReport
{
    public static function types(User $user): array
    {
        abort_unless($user->hasPermission('reportes'), 403);
        $types = $user->isAdmin() ? ['pacientes' => 'Pacientes registrados'] : [];
        if ($user->hasPermission('citas') && ($user->isAdmin() || $user->hasPermission('atenciones'))) {
            $types += ['citas' => 'Citas médicas', 'atenciones' => 'Atenciones cerradas', 'profesional' => 'Atenciones por profesional', 'especialidad' => 'Atenciones por especialidad'];
        }
        if ($user->hasPermission('ordenes')) {
            $types += ['laboratorio' => 'Órdenes de laboratorio', 'examenes' => 'Exámenes solicitados', 'pendientes' => 'Resultados pendientes', 'publicados' => 'Resultados publicados'];
        }

        return $types;
    }

    public static function encounters(User $user)
    {
        return MedicalEncounter::where('status', 'closed')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('professional_id', $user->role === 'medico' ? ($user->professional_id ?? 0) : 0));
    }

    public static function orders(User $user)
    {
        return LabOrder::visibleTo($user)->when($user->role === 'medico', fn ($q) => $q
            ->where('requested_by_professional_id', $user->professional_id ?? 0)->where('created_by', $user->id));
    }

    public static function build(Request $request): array
    {
        $user = $request->user();
        $types = self::types($user);
        $type = $request->input('tipo', array_key_first($types));
        abort_unless(is_string($type) && isset($types[$type]), 403);
        $title = $types[$type];
        $states = match ($type) {
            'pacientes' => Patient::STATUSES,
            'citas' => collect(AppointmentRequest::STATUSES)->map(fn ($s) => $s['label'])->all(),
            'laboratorio' => collect(LabOrder::STATUSES)->map(fn ($s) => $s[0])->all(),
            'atenciones','profesional','especialidad' => ['closed' => 'Cerrada'],
            default => collect(LabOrderItem::STATUSES)->map(fn ($s) => $s[0])->all(),
        };
        if ($type === 'pendientes') {
            unset($states['published'],$states['cancelled']);
        }
        if ($type === 'publicados') {
            $states = ['published' => 'Publicado'];
        }

        $from = $request->input('desde') ?? today()->startOfMonth()->toDateString();
        $to = $request->input('hasta') ?? today()->endOfMonth()->toDateString();
        $filters = validator(['desde' => $from, 'hasta' => $to] + $request->only('estado', 'profesional', 'especialidad'), [
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
            'estado' => ['nullable', 'string', Rule::in(array_keys($states))],
            'profesional' => 'nullable|integer|exists:professionals,id',
            'especialidad' => 'nullable|integer|exists:specialties,id',
        ])->validate();
        $end = CarbonImmutable::parse($to)->addDay();
        if ($end->gt(CarbonImmutable::parse($from)->addMonthsNoOverflow(12))) {
            throw ValidationException::withMessages(['hasta' => 'Elige un período de hasta 12 meses.']);
        }

        $group = "'Total'";
        $dimension = 'Actividad';
        $dateLabel = 'Fecha de atención';
        $pro = 'professional_id';
        $specialty = 'specialty_id';
        $status = 'status';
        switch ($type) {
            case 'pacientes':
                $q = Patient::query();
                $date = 'created_at';
                $dateLabel = 'Fecha de registro';
                break;
            case 'citas':
                $q = AppointmentRequest::visibleTo($user);
                $date = 'preferred_date';
                $dateLabel = 'Fecha de cita';
                break;
            case 'atenciones':
            case 'profesional':
            case 'especialidad':
                $q = self::encounters($user);
                $date = 'attended_at';
                if ($type === 'profesional') {
                    $q->leftJoin('professionals', 'professionals.id', '=', 'medical_encounters.professional_id');
                    $specialty = 'medical_encounters.specialty_id';
                    $dimension = 'Profesional';
                    $group = 'professionals.name';
                } elseif ($type === 'especialidad') {
                    $q->leftJoin('specialties', 'specialties.id', '=', 'medical_encounters.specialty_id');
                    $dimension = 'Especialidad';
                    $group = 'specialties.name';
                }
                break;
            default:
                $q = self::orders($user);
                $date = 'requested_at';
                $dateLabel = 'Fecha de solicitud';
                $pro = 'requested_by_professional_id';
                $specialty = 'professionals.specialty_id';
                $q->leftJoin('professionals', 'professionals.id', '=', 'lab_orders.requested_by_professional_id');
                if ($type !== 'laboratorio') {
                    $q->join('lab_order_items as i', 'i.lab_order_id', '=', 'lab_orders.id')
                        ->join('lab_exams', 'lab_exams.id', '=', 'i.lab_exam_id');
                    $status = 'i.status';
                    $dimension = 'Examen';
                    $group = 'lab_exams.name';
                    if ($type === 'publicados') {
                        $date = 'i.published_at';
                        $dateLabel = 'Fecha de publicación';
                    }
                }
        }
        $professionals = $specialties = collect();
        $summary = "$dateLabel · $from — $to";
        if ($type !== 'pacientes') {
            $professionals = Professional::when($user->role === 'medico', fn ($q) => $q->whereKey($user->professional_id ?? 0))->orderBy('name')->pluck('name', 'id');
            $specialties = Specialty::orderBy('name')->pluck('name', 'id');
            if ($id = $filters['profesional'] ?? null) {
                abort_unless(isset($professionals[$id]), 403);
                $q->where($pro, $id);
                $summary .= ' · '.$professionals[$id];
            }
            if ($id = $filters['especialidad'] ?? null) {
                $q->where($specialty, $id);
                $summary .= ' · '.$specialties[$id];
            }
        }
        if (isset($filters['estado'])) {
            $summary .= ' · '.$states[$filters['estado']];
        }
        // Evitar fusionar profesionales o exámenes homónimos.
        if ($type === 'profesional') {
            $q->groupBy('professionals.id');
        }
        if ($group === 'lab_exams.name') {
            $q->groupBy('lab_exams.id');
        }
        $rows = $q->where($date, '>=', $from)->where($date, '<', $end->toDateString())
            ->whereIn($status, isset($filters['estado']) ? [$filters['estado']] : array_keys($states))
            ->toBase()->selectRaw("substr($date,1,7) as periodo, $group as grupo, $status as estado, count(*) as total")
            ->groupBy('periodo', 'grupo', 'estado')->orderByDesc('periodo')->orderBy('grupo')->orderBy('estado')
            ->limit(2001)->get()->map(fn ($row) => [$row->periodo, $row->grupo ?? 'Sin asignar', $states[$row->estado], (int) $row->total]);
        if ($rows->count() > 2000) {
            throw ValidationException::withMessages(['hasta' => 'Más de 2000 grupos. Reduce el período o aplica filtros.']);
        }
        $headers = ['Mes', $dimension, 'Estado', 'Cantidad'];

        return compact('types', 'type', 'title', 'states', 'from', 'to', 'professionals', 'specialties', 'summary', 'headers', 'rows', 'filters');
    }
}
