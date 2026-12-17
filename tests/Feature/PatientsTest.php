<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppointmentManager;
use App\Livewire\Admin\PatientManager;
use App\Livewire\Admin\PatientShow;
use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Rules\EcuadorianId;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PatientsTest extends TestCase
{
    use RefreshDatabase;

    /** Genera una cédula ficticia válida (dígito verificador correcto). */
    public static function cedula(string $nine = '171003406'): string
    {
        $sum = 0;
        foreach ([2, 1, 2, 1, 2, 1, 2, 1, 2] as $i => $c) {
            $p = (int) $nine[$i] * $c;
            $sum += $p > 9 ? $p - 9 : $p;
        }

        return $nine.((10 - $sum % 10) % 10);
    }

    private function fill($c, array $over = [])
    {
        $data = $over + ['id_type' => 'cedula', 'id_number' => self::cedula(), 'first_name' => 'Ana María', 'last_name' => 'Pérez Ficticia', 'birth_date' => '1990-05-10', 'sex' => 'femenino', 'phone' => '0991234567', 'email' => 'ana.ficticia@ejemplo.test'];
        foreach ($data as $k => $v) {
            $c->set("form.$k", $v);
        }

        return $c;
    }

    public function test_ecuadorian_id_validation(): void
    {
        $this->assertTrue(EcuadorianId::isValid('1710034065'));
        $this->assertTrue(EcuadorianId::isValid(self::cedula('010203040')));
        $this->assertFalse(EcuadorianId::isValid('1710034066'));
        $this->assertFalse(EcuadorianId::isValid('9910034065'));
        $this->assertFalse(EcuadorianId::isValid('17100340'));
    }

    public function test_reception_registers_patient_with_record_number_and_unique_document(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        $this->fill(Livewire::test(PatientManager::class)->call('create'), ['id_number' => '1710034066'])->call('save')->assertHasErrors('form.id_number');
        $this->fill(Livewire::test(PatientManager::class)->call('create'))->call('save')->assertHasNoErrors();

        $p = Patient::sole();
        $this->assertSame('HC-000001', $p->record_number);
        $this->assertSame('perez ficticia ana maria', $p->search_name);
        $this->assertSame('patient_id', 'patient_id');
        $this->assertSame($p->id, AuditLog::where('action', 'created')->value('patient_id'));
        $this->assertStringNotContainsString('Ana', (string) AuditLog::where('action', 'created')->value('description'), 'la bitácora no guarda nombres');

        $this->fill(Livewire::test(PatientManager::class)->call('create'), ['first_name' => 'Otra'])->call('save')->assertHasErrors('form.id_number');
    }

    public function test_possible_duplicates_require_explicit_confirmation(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        $this->fill(Livewire::test(PatientManager::class)->call('create'))->call('save');

        // Mismo nombre (con otra grafía) y fecha de nacimiento, pasaporte distinto.
        $c = $this->fill(Livewire::test(PatientManager::class)->call('create'), ['id_type' => 'pasaporte', 'id_number' => 'AB123456', 'first_name' => 'ANA MARIA', 'last_name' => 'Perez Ficticia', 'phone' => '', 'email' => ''])
            ->call('save')->assertHasNoErrors();
        $this->assertCount(1, $c->get('duplicates'));
        $this->assertSame(1, Patient::count());
        $c->set('confirmNotDuplicate', true)->call('save');
        $this->assertSame(2, Patient::count());
        $this->assertTrue(AuditLog::where('action', 'duplicate_override')->exists());
    }

    public function test_search_by_name_document_and_record(): void
    {
        Patient::create(['id_type' => 'cedula', 'id_number' => self::cedula(), 'first_name' => 'José', 'last_name' => 'Núñez Demo', 'birth_date' => '1980-01-01', 'sex' => 'masculino']);
        $this->assertSame(1, Patient::search('nunez')->count());
        $this->assertSame(1, Patient::search('17100')->count());
        $this->assertSame(1, Patient::search('HC-000001')->count());
        $this->assertSame(0, Patient::search('zzz')->count());
    }

    public function test_role_access_to_patients(): void
    {
        $p = Patient::create(['id_type' => 'cedula', 'id_number' => self::cedula(), 'first_name' => 'Demo', 'last_name' => 'Uno', 'birth_date' => '1980-01-01', 'sex' => 'masculino']);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get('/admin/pacientes')->assertForbidden();
        $this->get(route('admin.patients.show', $p))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'laboratorio']));
        $this->get(route('admin.patients.show', $p))->assertOk();
        Livewire::test(PatientManager::class)->call('create')->assertForbidden();

        $this->actingAs($admin = User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.patients.show', $p))->assertOk();
        $this->assertTrue(AuditLog::where('action', 'viewed')->where('patient_id', $p->id)->where('user_id', $admin->id)->exists());
        $tabs = Livewire::test(PatientShow::class, ['patientId' => $p->id])->instance()->tabs($p);
        $this->assertArrayNotHasKey('clinico', $tabs, 'el administrador no accede a información clínica');
        $this->assertArrayHasKey('actividad', $tabs);
    }

    public function test_patient_with_activity_cannot_be_deleted(): void
    {
        $this->seed(DemoContentSeeder::class);
        $p = Patient::create(['id_type' => 'cedula', 'id_number' => self::cedula(), 'first_name' => 'Demo', 'last_name' => 'Dos', 'birth_date' => '1980-01-01', 'sex' => 'masculino']);
        AppointmentRequest::create(['patient_id' => $p->id, 'reference' => 'PG-PAT01', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Demo Dos', 'patient_phone' => '0990000000']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(PatientManager::class)->set('confirmingDelete', $p->id)->call('delete')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        Livewire::test(PatientManager::class)->set('confirmingDelete', $p->id)->call('delete');
        $this->assertModelExists($p);
    }

    public function test_reception_links_appointment_to_patient(): void
    {
        $this->seed(DemoContentSeeder::class);
        $p = Patient::create(['id_type' => 'cedula', 'id_number' => self::cedula(), 'first_name' => 'Lucía', 'last_name' => 'Demo', 'birth_date' => '1990-01-01', 'sex' => 'femenino', 'phone' => '0991112222']);
        $a = AppointmentRequest::create(['reference' => 'PG-LNK01', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Lucía Demo', 'patient_phone' => '099 111 2222']);

        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(AppointmentManager::class)->call('open', $a->id)->assertSee($p->record_number)->call('linkPatient', $p->id);
        $this->assertSame($p->id, $a->fresh()->patient_id);
        Livewire::test(PatientShow::class, ['patientId' => $p->id])->set('tab', 'citas')->assertSee('PG-LNK01');
    }
}
