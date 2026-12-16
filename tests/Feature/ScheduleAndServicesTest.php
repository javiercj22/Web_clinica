<?php

namespace Tests\Feature;

use App\Livewire\Admin\ScheduleManager;
use App\Livewire\Admin\ServiceManager;
use App\Livewire\AppointmentWizard;
use App\Models\AppointmentRequest;
use App\Models\Professional;
use App\Models\ProfessionalSchedule;
use App\Models\ScheduleBlock;
use App\Models\Service;
use App\Models\User;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduleAndServicesTest extends TestCase
{
    use RefreshDatabase;

    private Professional $pro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        RateLimiter::clear('appointment:127.0.0.1');
        $this->pro = Professional::where('is_active', true)->whereNotNull('specialty_id')->firstOrFail();
    }

    /** Próxima fecha (desde mañana) con el día ISO indicado. */
    private function next(int $weekday): string
    {
        $d = CarbonImmutable::now(Availability::TZ)->addDay();
        while ($d->dayOfWeekIso !== $weekday) {
            $d = $d->addDay();
        }

        return $d->toDateString();
    }

    public function test_default_center_schedule_applies_without_own_schedule(): void
    {
        $this->assertSame([], Availability::offered($this->pro->id, $this->pro->specialty_id, $this->next(7)));   // domingo
        $monday = Availability::offered($this->pro->id, $this->pro->specialty_id, $this->next(1));
        $this->assertContains('08:00', $monday);
        $this->assertContains('17:00', $monday);
        $this->assertNotContains('12:00', $monday);   // pausa del mediodía
        $this->assertNotContains('17:30', $monday);   // la cita debe terminar dentro del rango
    }

    public function test_own_schedule_replaces_default_and_drives_wizard(): void
    {
        ProfessionalSchedule::create(['professional_id' => $this->pro->id, 'weekday' => 2, 'starts_at' => '15:00', 'ends_at' => '16:00', 'slot_minutes' => 20]);

        $this->assertSame(['15:00', '15:20', '15:40'], Availability::offered($this->pro->id, $this->pro->specialty_id, $this->next(2)));
        $this->assertSame([], Availability::offered($this->pro->id, $this->pro->specialty_id, $this->next(1)));

        $c = Livewire::test(AppointmentWizard::class)->call('selectSpecialty', $this->pro->specialty_id)->call('selectProfessional', $this->pro->id);
        $days = $c->instance()->days->map->dayOfWeekIso->unique()->values()->all();
        $this->assertSame([2], $days);
    }

    public function test_bulk_available_days_matches_per_day_calculation_with_few_queries(): void
    {
        ProfessionalSchedule::create(['professional_id' => $this->pro->id, 'weekday' => 1, 'starts_at' => '08:00', 'ends_at' => '09:00', 'slot_minutes' => 30]);
        ProfessionalSchedule::create(['professional_id' => $this->pro->id, 'weekday' => 4, 'starts_at' => '10:00', 'ends_at' => '11:00', 'slot_minutes' => 60]);
        $thu = $this->next(4);
        // El único horario del jueves queda ocupado y un lunes queda bloqueado.
        AppointmentRequest::create(['reference' => 'PG-B1', 'specialty_id' => $this->pro->specialty_id, 'professional_id' => $this->pro->id, 'preferred_date' => $thu, 'preferred_time' => '10:00', 'patient_name' => 'X', 'patient_phone' => '0990000000']);
        ScheduleBlock::create(['professional_id' => $this->pro->id, 'starts_on' => $this->next(1), 'ends_on' => $this->next(1)]);

        $from = CarbonImmutable::now(Availability::TZ)->addDay()->startOfDay();
        $to = $from->addDays(29);
        foreach ([$this->pro->id, null] as $pid) {
            $expected = [];
            for ($d = $from; $d->lte($to); $d = $d->addDay()) {
                if (Availability::hasAvailability($pid, $this->pro->specialty_id, $d->toDateString())) {
                    $expected[] = $d->toDateString();
                }
            }
            \DB::enableQueryLog();
            \DB::flushQueryLog();
            $this->assertSame($expected, Availability::availableDays($pid, $this->pro->specialty_id, $from, $to));
            $this->assertLessThanOrEqual(5, count(\DB::getQueryLog()));
        }
        $this->assertNotContains($thu, Availability::availableDays($this->pro->id, $this->pro->specialty_id, $from, $to));
    }

    public function test_blocks_remove_days_for_professional_and_center(): void
    {
        $mon = $this->next(1);
        ScheduleBlock::create(['professional_id' => $this->pro->id, 'starts_on' => $mon, 'ends_on' => $mon, 'reason' => 'Vacaciones']);
        $this->assertSame([], Availability::offered($this->pro->id, $this->pro->specialty_id, $mon));

        $tue = $this->next(2);
        ScheduleBlock::create(['professional_id' => null, 'starts_on' => $tue, 'ends_on' => $tue, 'reason' => 'Feriado']);
        $this->assertSame([], Availability::offered(null, $this->pro->specialty_id, $tue));
    }

    public function test_wizard_rejects_time_outside_schedule_and_saves_service(): void
    {
        $service = Service::create(['specialty_id' => $this->pro->specialty_id, 'name' => 'Control general', 'duration_minutes' => 30]);
        $mon = $this->next(1);
        $base = fn () => Livewire::test(AppointmentWizard::class)
            ->call('selectSpecialty', $this->pro->specialty_id)->call('selectProfessional', $this->pro->id)
            ->call('selectDate', $mon)->set('name', 'Paciente Prueba')->set('phone', '0991234567')->set('consent', true);

        $base()->set('time', '12:30')->call('submit')->assertHasErrors('time');
        $base()->set('time', '09:30')->set('serviceId', $service->id)->call('submit')->assertHasNoErrors()->assertSet('submitted', true);
        $this->assertSame($service->id, AppointmentRequest::sole()->service_id);
    }

    public function test_admin_saves_week_and_rejects_overlaps(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        $c = Livewire::test(ScheduleManager::class)->call('selectProfessional', $this->pro->id)->assertSet('usesDefault', true);

        $week = array_fill_keys(range(1, 7), []);
        $week[1] = [['start' => '08:00', 'end' => '10:00', 'step' => 30], ['start' => '09:30', 'end' => '11:00', 'step' => 30]];
        $c->set('week', $week)->call('save')->assertHasErrors('week.1');
        $this->assertSame(0, ProfessionalSchedule::count());

        $week[1] = [['start' => '08:00', 'end' => '10:00', 'step' => 30]];
        $week[3] = [['start' => '14:00', 'end' => '15:00', 'step' => 60]];
        $c->set('week', $week)->call('save')->assertHasNoErrors()->assertSet('usesDefault', false);
        $this->assertSame(2, ProfessionalSchedule::where('professional_id', $this->pro->id)->count());

        $c->call('useDefault');
        $this->assertSame(0, ProfessionalSchedule::count());
    }

    public function test_admin_adds_and_removes_block(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        $mon = $this->next(1);
        $c = Livewire::test(ScheduleManager::class)->call('selectProfessional', $this->pro->id)
            ->set('block.scope', 'center')->set('block.starts_on', $mon)->set('block.ends_on', $mon)->set('block.reason', 'Feriado')
            ->call('addBlock')->assertHasNoErrors();
        $b = ScheduleBlock::sole();
        $this->assertNull($b->professional_id);

        $c->set('block.starts_on', '2020-01-01')->set('block.ends_on', '2020-01-02')->call('addBlock')->assertHasErrors('block.starts_on');
        $c->call('removeBlock', $b->id);
        $this->assertSame(0, ScheduleBlock::count());
    }

    public function test_reschedule_respects_schedule(): void
    {
        $a = AppointmentRequest::create(['reference' => 'PG-R1', 'specialty_id' => $this->pro->specialty_id, 'professional_id' => $this->pro->id, 'preferred_date' => $this->next(1), 'preferred_time' => '09:00', 'patient_name' => 'Paciente', 'patient_phone' => '0990000000']);
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(\App\Livewire\Admin\AppointmentManager::class)->call('open', $a->id)->call('startReschedule')
            ->set('newDate', $this->next(7))->set('newTime', '09:00')->call('reschedule')->assertHasErrors('newTime');
        $this->assertSame('09:00', $a->fresh()->preferred_time);
    }

    public function test_service_crud_and_permissions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Livewire::test(ServiceManager::class)->call('create')
            ->set('form.specialty_id', $this->pro->specialty_id)->set('form.name', 'Ecografía')->set('form.duration_minutes', 5)
            ->call('save')->assertHasErrors('form.duration_minutes')
            ->set('form.duration_minutes', 45)->set('form.price', '35')->call('save')->assertHasNoErrors();
        $this->assertSame('35.00', Service::sole()->price);
        $this->get('/admin/servicios')->assertOk();
        $this->get('/admin/horarios')->assertForbidden();   // el editor no gestiona agenda
    }
}
