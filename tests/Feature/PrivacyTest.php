<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_page_reflects_retention_and_rights(): void
    {
        config(['clinic.retention.appointments_months' => 18]);
        $this->get('/privacidad')->assertOk()->assertSee('18 meses')->assertSee('portabilidad')->assertDontSee('no almacenan');
    }

    public function test_purge_anonymizes_old_appointments_and_deletes_old_messages(): void
    {
        $this->seed(DemoContentSeeder::class);
        $make = fn ($ref, $ago) => tap(AppointmentRequest::create(['reference' => $ref, 'specialty_id' => 1, 'preferred_date' => now()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Ana Real', 'patient_phone' => '0991112222', 'patient_email' => 'ana@correo.test']))
            ->forceFill(['created_at' => now()->subMonths($ago)])->save();
        $make('PG-OLD', 30);
        $make('PG-NEW', 1);
        ContactMessage::create(['name' => 'X', 'email' => 'x@correo.test', 'subject' => 'Hola', 'message' => 'Mensaje antiguo de prueba'])->forceFill(['created_at' => now()->subMonths(13)])->save();
        ContactMessage::create(['name' => 'Y', 'email' => 'y@correo.test', 'subject' => 'Hola', 'message' => 'Mensaje reciente de prueba']);

        $this->artisan('clinic:purge-personal-data --dry-run')->assertSuccessful();
        $this->assertSame(2, ContactMessage::count());

        $this->artisan('clinic:purge-personal-data')->assertSuccessful();
        $old = AppointmentRequest::where('reference', 'PG-OLD')->sole();
        $this->assertSame(['Anonimizado', '—', null], [$old->patient_name, $old->patient_phone, $old->patient_email]);
        $this->assertSame('Ana Real', AppointmentRequest::where('reference', 'PG-NEW')->value('patient_name'));
        $this->assertSame(['Y'], ContactMessage::pluck('name')->all());
    }
}
