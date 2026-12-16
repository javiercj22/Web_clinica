<?php

namespace Tests\Feature;

use App\Livewire\Admin\GlobalSearch;
use App\Livewire\Admin\NotificationBell;
use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanelToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        AppointmentRequest::create(['reference' => 'PG-ABC123', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Lucía Torres', 'patient_phone' => '0990000000']);
        ContactMessage::create(['name' => 'Pedro', 'email' => 'p@correo.test', 'subject' => 'Consulta de precios', 'message' => 'Mensaje de prueba suficiente']);
    }

    public function test_search_respects_role_permissions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        $groups = Livewire::test(GlobalSearch::class)->set('q', 'Lucía')->instance()->results();
        $this->assertArrayHasKey('Citas', $groups);

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $search = Livewire::test(GlobalSearch::class);
        $this->assertArrayNotHasKey('Citas', $search->set('q', 'Lucía')->instance()->results());
        $this->assertArrayNotHasKey('Citas', $search->set('q', 'PG-ABC')->instance()->results());
        $this->assertArrayHasKey('Especialidades', $search->set('q', 'Pediatr')->instance()->results());
        $search->set('q', '%')->assertOk();
    }

    public function test_bell_shows_pending_items_by_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(NotificationBell::class)->assertSee('1 solicitud de cita por confirmar')->assertSee('1 mensaje sin leer');

        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Livewire::test(NotificationBell::class)->assertDontSee('solicitud')->assertSee('Todo al día');
    }

    public function test_admin_layout_renders_tools(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk()->assertSee('Buscar citas, módulos', false)->assertDontSee('Notificaciones (demo)');
    }
}
