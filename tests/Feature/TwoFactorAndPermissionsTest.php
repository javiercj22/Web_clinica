<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppointmentManager;
use App\Livewire\Admin\UserManager;
use App\Models\AppointmentRequest;
use App\Models\Professional;
use App\Models\User;
use App\Support\Totp;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TwoFactorAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_matches_rfc6238_reference_vector(): void
    {
        // RFC 6238, apéndice B: secreto "12345678901234567890", T = 59 s → 94287082 (8 dígitos) → 287082 (6 dígitos).
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame(1, Totp::verify($secret, '287082', null, 59));
        $this->assertNull(Totp::verify($secret, '287082', 1, 59), 'un código ya usado no puede reutilizarse');
    }

    public function test_privileged_role_must_set_up_two_factor_before_using_panel(): void
    {
        config(['security.two_factor.enforced' => true]);
        $user = User::factory()->create(['role' => 'admin', 'password' => 'Secreta12345']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'Secreta12345'])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertRedirect(route('admin.two-factor.setup'));
        $this->get('/admin/two-factor')->assertStatus(404);

        $this->get(route('admin.two-factor.setup'))->assertOk()->assertSee('Activa la verificación en dos pasos');
        $secret = session('2fa.setup_secret');
        $this->post(route('admin.two-factor.enable'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('admin.two-factor.enable'), ['code' => Totp::code($secret, Totp::currentStep())])->assertRedirect(route('admin.two-factor.setup'));
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->get('/admin')->assertOk();
    }

    public function test_login_with_two_factor_requires_valid_code(): void
    {
        config(['security.two_factor.enforced' => true]);
        $secret = Totp::generateSecret();
        $user = User::factory()->create(['role' => 'admin', 'password' => 'Secreta12345']);
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $recovery = $user->regenerateRecoveryCodes();

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'Secreta12345'])->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest();
        $this->post(route('admin.two-factor.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post(route('admin.two-factor.verify'), ['code' => $recovery[0]])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes, 'el código de recuperación es de un solo uso');
        $this->assertNotSame($secret, \DB::table('users')->where('id', $user->id)->value('two_factor_secret'), 'el secreto se guarda cifrado');
    }

    public function test_admin_cannot_create_superadmin_and_doctor_needs_professional(): void
    {
        $this->seed(DemoContentSeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $c = Livewire::test(UserManager::class)->call('create')
            ->set('form.name', 'Nuevo Super')->set('form.email', 'super@ejemplo.test')
            ->set('form.password', 'Secreta12345')->set('form.password_confirmation', 'Secreta12345')
            ->set('form.role', 'superadmin')->call('save')->assertHasErrors('form.role');
        $c->set('form.role', 'medico')->call('save')->assertHasErrors('form.professional_id');
        $pro = Professional::first();
        $c->set('form.professional_id', (string) $pro->id)->call('save')->assertHasNoErrors();
        $this->assertSame($pro->id, User::where('email', 'super@ejemplo.test')->value('professional_id'));
    }

    public function test_doctor_sees_only_own_appointments_and_cannot_change_them(): void
    {
        $this->seed(DemoContentSeeder::class);
        [$mine, $other] = Professional::take(2)->get();
        $make = fn ($ref, $pro) => AppointmentRequest::create(['reference' => $ref, 'specialty_id' => $pro->specialty_id ?? 1, 'professional_id' => $pro->id, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Paciente '.$ref, 'patient_phone' => '0990000000']);
        $a = $make('PG-MINE1', $mine);
        $b = $make('PG-OTHR1', $other);

        $this->actingAs(User::factory()->create(['role' => 'medico', 'professional_id' => $mine->id]));
        Livewire::test(AppointmentManager::class)->assertSee('PG-MINE1')->assertDontSee('PG-OTHR1')
            ->call('open', $a->id)->call('confirm')->assertForbidden();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(AppointmentManager::class)->call('open', $b->id);
    }

    public function test_attended_and_no_show_statuses(): void
    {
        $this->seed(DemoContentSeeder::class);
        $a = AppointmentRequest::create(['reference' => 'PG-ATT01', 'specialty_id' => 1, 'preferred_date' => now()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Paciente Prueba', 'patient_phone' => '0990000000', 'status' => 'confirmed']);
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(AppointmentManager::class)->call('open', $a->id)->call('markAttended');
        $this->assertSame('attended', $a->fresh()->status);
        Livewire::test(AppointmentManager::class)->call('open', $a->id)->call('confirm')->assertStatus(422);
    }

    public function test_doctor_cannot_reach_other_appointments_through_search_or_bell(): void
    {
        $this->seed(DemoContentSeeder::class);
        [$mine, $other] = Professional::take(2)->get();
        AppointmentRequest::create(['reference' => 'PG-OTHR2', 'specialty_id' => 1, 'professional_id' => $other->id, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'Ajena Paciente', 'patient_phone' => '0990000000']);
        $this->actingAs(User::factory()->create(['role' => 'medico', 'professional_id' => $mine->id]));

        $groups = Livewire::test(\App\Livewire\Admin\GlobalSearch::class)->set('q', 'Ajena')->instance()->results();
        $this->assertArrayNotHasKey('Citas', $groups);
        Livewire::test(\App\Livewire\Admin\NotificationBell::class)->assertDontSee('por confirmar');
        $this->get('/admin')->assertOk()->assertDontSee('PG-OTHR2');
    }

    public function test_active_two_factor_cannot_be_replaced_from_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($user)->withSession(['2fa.setup_secret' => $s = Totp::generateSecret()])
            ->post(route('admin.two-factor.enable'), ['code' => Totp::code($s, Totp::currentStep())])->assertStatus(409);
    }
}