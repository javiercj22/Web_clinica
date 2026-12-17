<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/nosotros', '/especialidades', '/especialidades/pediatria', '/equipo-medico', '/promociones', '/instalaciones', '/blog', '/contacto', '/agendar-cita', '/privacidad'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_requires_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_modules_load_for_authenticated_user(): void
    {
        foreach (array_keys(config('admin.roles')) as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/admin')->assertOk();
            foreach (array_keys(config('admin.modules')) as $m) {
                $this->get("/admin/$m")->assertStatus($user->canAccessModule($m) ? 200 : 403);
            }
        }
    }
}
