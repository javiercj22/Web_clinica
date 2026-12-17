<?php

namespace Tests\Feature;

use App\Interoperability\Contracts\HealthRecordGateway;
use App\Interoperability\Gateways\DisabledGateway;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InteroperabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_gateway_is_disabled_and_never_sends(): void
    {
        Http::preventStrayRequests();

        $gateway = app(HealthRecordGateway::class);

        $this->assertInstanceOf(DisabledGateway::class, $gateway);
        $this->assertFalse($gateway->isConfigured());
        $this->assertFalse(config('interoperability.pras.enabled'));

        $result = $gateway->submit([['code' => 'AT-DEMO-00001']]);
        $this->assertFalse($result->sent);
        $this->assertSame('Pendiente de autorización y configuración oficial', $result->message);
    }

    /** PRAS queda reservado (fuera del alcance de esta etapa): prototipo intacto, sólo visible al superadministrador. */
    public function test_pras_is_reserved_and_untouched(): void
    {
        $this->seed(DemoContentSeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->get('/admin/pras')->assertOk()
            ->assertSee('Pendiente de autorización y configuración oficial')
            ->assertSee('Reservado')
            ->assertDontSee('Conexión exitosa');

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/pras')->assertForbidden();
    }

    public function test_clinical_modules_require_login(): void
    {
        foreach (['pacientes', 'atenciones', 'reportes', 'pras', 'arquitectura'] as $m) {
            $this->get("/admin/$m")->assertRedirect('/admin/login');
        }
    }
}
