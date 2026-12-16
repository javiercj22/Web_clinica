<?php

namespace App\Support;

use App\Models\AppointmentRequest;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\ScheduleBlock;
use Carbon\CarbonImmutable;

/**
 * Fuente única de disponibilidad para el sitio (asistente de citas) y el panel (reprogramación).
 *
 * - Profesional con horario semanal configurado: se usan sus bloques del día.
 * - Profesional sin horario configurado: se usa el horario por defecto del centro (config/clinic.php).
 * - "Sin preferencia": unión de los horarios de los profesionales activos de la especialidad.
 * - Los bloqueos (vacaciones, feriados) del profesional o de todo el centro anulan el día.
 */
class Availability
{
    public const TZ = 'America/Guayaquil';

    /** Horarios ofrecidos ese día (sin descontar los ocupados). */
    public static function offered(?int $professionalId, ?int $specialtyId, string $date): array
    {
        $day = CarbonImmutable::parse($date, self::TZ);
        if (self::centerBlocked($day)) {
            return [];
        }

        $ids = $professionalId
            ? [$professionalId]
            : Professional::active()->where('specialty_id', $specialtyId)->pluck('id')->all();

        if (! $ids) {
            return self::fromRanges(self::defaultRanges($day->dayOfWeekIso));
        }

        $times = [];
        foreach ($ids as $id) {
            if (self::professionalBlocked($id, $day)) {
                continue;
            }
            $times = array_merge($times, self::professionalTimes($id, $day));
        }
        $times = array_values(array_unique($times));
        sort($times);

        return $times;
    }

    /** Mapa hora => libre para el asistente. Sólo bloquea horarios cuando hay profesional elegido. */
    public static function slots(?int $professionalId, ?int $specialtyId, string $date): array
    {
        $taken = AppointmentRequest::takenSlots($professionalId, $date);

        return collect(self::offered($professionalId, $specialtyId, $date))
            ->mapWithKeys(fn ($t) => [$t => ! in_array($t, $taken, true)])->all();
    }

    /**
     * Días (Y-m-d) con al menos un horario libre entre dos fechas, con un número fijo de consultas
     * (horarios, bloqueos y citas se cargan en bloque) para no consultar la base por cada día.
     */
    public static function availableDays(?int $professionalId, ?int $specialtyId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $ids = $professionalId ? [$professionalId] : Professional::active()->where('specialty_id', $specialtyId)->pluck('id')->all();
        $schedules = ProfessionalSchedule::whereIn('professional_id', $ids)->get()->groupBy('professional_id');
        $blocks = ScheduleBlock::where(fn ($q) => $q->whereNull('professional_id')->orWhereIn('professional_id', $ids))
            ->whereDate('ends_on', '>=', $from->toDateString())->whereDate('starts_on', '<=', $to->toDateString())->get();
        $taken = $professionalId
            ? AppointmentRequest::blocking()->where('professional_id', $professionalId)
                ->whereBetween('preferred_date', [$from->toDateString(), $to->toDateString().' 23:59:59'])->get(['preferred_date', 'preferred_time'])
                ->groupBy(fn ($a) => $a->preferred_date->toDateString())->map->pluck('preferred_time')
            : collect();

        $blockedFor = fn (?int $pid, string $d) => $blocks->contains(fn ($b) => ($b->professional_id === $pid)
            && $b->starts_on->toDateString() <= $d && $b->ends_on->toDateString() >= $d);

        $days = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $d = $day->toDateString();
            if ($blockedFor(null, $d)) {
                continue;
            }
            $times = [];
            foreach ($ids ?: [null] as $id) {
                if ($id && $blockedFor($id, $d)) {
                    continue;
                }
                $rows = $id ? ($schedules[$id] ?? collect()) : collect();
                $times = array_merge($times, $rows->isEmpty()
                    ? self::fromRanges(self::defaultRanges($day->dayOfWeekIso))
                    : self::fromRanges($rows->where('weekday', $day->dayOfWeekIso)->map(fn ($r) => [$r->starts_at, $r->ends_at, $r->slot_minutes])->all()));
            }
            if (array_diff(array_unique($times), ($taken[$d] ?? collect())->all())) {
                $days[] = $d;
            }
        }

        return $days;
    }

    public static function hasAvailability(?int $professionalId, ?int $specialtyId, string $date): bool
    {
        return in_array(true, self::slots($professionalId, $specialtyId, $date), true);
    }

    private static function professionalTimes(int $id, CarbonImmutable $day): array
    {
        $rows = ProfessionalSchedule::where('professional_id', $id)->get();
        if ($rows->isEmpty()) {
            return self::fromRanges(self::defaultRanges($day->dayOfWeekIso));
        }

        return self::fromRanges($rows->where('weekday', $day->dayOfWeekIso)
            ->map(fn ($r) => [$r->starts_at, $r->ends_at, $r->slot_minutes])->all());
    }

    /** @param  array<array{0:string,1:string,2?:int}>  $ranges */
    public static function fromRanges(array $ranges): array
    {
        $out = [];
        foreach ($ranges as $r) {
            [$start, $end] = $r;
            $step = max(10, (int) ($r[2] ?? 30));
            $t = CarbonImmutable::createFromFormat('H:i', $start);
            $limit = CarbonImmutable::createFromFormat('H:i', $end);
            // La última cita debe terminar dentro del rango.
            while ($t->addMinutes($step)->lte($limit)) {
                $out[] = $t->format('H:i');
                $t = $t->addMinutes($step);
            }
        }

        return $out;
    }

    private static function defaultRanges(int $weekday): array
    {
        return config("clinic.default_schedule.$weekday", []);
    }

    private static function centerBlocked(CarbonImmutable $day): bool
    {
        return ScheduleBlock::whereNull('professional_id')
            ->whereDate('starts_on', '<=', $day->toDateString())->whereDate('ends_on', '>=', $day->toDateString())->exists();
    }

    private static function professionalBlocked(int $id, CarbonImmutable $day): bool
    {
        return ScheduleBlock::where('professional_id', $id)
            ->whereDate('starts_on', '<=', $day->toDateString())->whereDate('ends_on', '>=', $day->toDateString())->exists();
    }
}
