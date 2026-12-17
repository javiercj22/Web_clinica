<?php

namespace Tests\Feature;

use App\Models\LabOrderItem;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Models\PatientAccount;
use App\Models\User;
use Database\Seeders\DemoClinicalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_loads_fictitious_data_once_and_never_in_production(): void
    {
        Storage::fake('local');
        $this->seed(DemoClinicalSeeder::class);
        $this->assertSame(8, Patient::where('admin_notes', 'like', '[DEMO]%')->count());
        $this->assertSame(3, MedicalEncounter::count());
        $this->assertEqualsCanonicalizing(['registered', 'sample_received', 'processing', 'pending_validation', 'validated', 'published'], LabOrderItem::distinct()->pluck('status')->all());
        $this->assertTrue(PatientAccount::sole()->isUsable());
        $this->assertTrue(User::where('email', 'demo.medico@centromedicopg.test')->value('professional_id') > 0);

        $this->seed(DemoClinicalSeeder::class);
        $this->assertSame(8, Patient::count(), 'no se duplican al volver a ejecutar');

        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new DemoClinicalSeeder)->run();
    }

    public function test_portal_login_ignores_intended_admin_url(): void
    {
        $this->seed(DemoClinicalSeeder::class);
        $acc = PatientAccount::sole();
        $acc->update(['password' => 'Clave12345ab']);
        $this->withSession(['url.intended' => url('/admin/reportes')])
            ->post(route('portal.login.store'), ['email' => $acc->email, 'password' => 'Clave12345ab'])
            ->assertRedirect(route('portal.dashboard'));
    }

    public function test_doctor_dashboard_is_personalized_and_scoped(): void
    {
        $this->seed(DemoClinicalSeeder::class);
        $doctor = User::where('email', 'demo.medico@centromedicopg.test')->first();
        $this->actingAs($doctor)->get('/admin')->assertOk()
            ->assertSee('Dr. Andrés Demo Salazar')->assertSee('Mi agenda de hoy')->assertSee('16:00')->assertSee('Iniciar atención');

        // Otro médico no ve la agenda ajena.
        $other = User::factory()->create(['role' => 'medico', 'name' => 'Dra. Otra Demo', 'professional_id' => \App\Models\Professional::where('id', '!=', $doctor->professional_id)->value('id')]);
        $this->actingAs($other)->get('/admin')->assertOk()->assertSee('Dra. Otra Demo')->assertDontSee('PG-DEMOHOY')->assertSee('Hoy no tienes citas programadas');

        // Otros roles no ven el bloque del médico.
        $this->actingAs(User::factory()->create(['role' => 'recepcion']))->get('/admin')->assertOk()->assertDontSee('Mi agenda de hoy');
    }
}