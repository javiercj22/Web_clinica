<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppointmentManager;
use App\Livewire\Admin\PromotionManager;
use App\Livewire\Admin\UserManager;
use App\Models\AuditLog;
use App\Models\Faq;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class RolesAndUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    private function user(string $role, array $attrs = []): User
    {
        return User::factory()->create(['role' => $role] + $attrs);
    }

    public function test_editor_can_manage_content_but_not_appointments_or_users(): void
    {
        $this->actingAs($this->user('editor'));
        $this->get('/admin/blog')->assertOk();
        $this->get('/admin/promociones')->assertOk();
        foreach (['citas', 'mensajes', 'usuarios', 'roles', 'pacientes', 'pras', 'configuracion'] as $m) {
            $this->get("/admin/$m")->assertForbidden();
        }
        // Tampoco puede invocar el componente directamente.
        Livewire::test(AppointmentManager::class)->assertForbidden();
        Livewire::test(UserManager::class)->assertForbidden();
    }

    public function test_reception_sees_agenda_messages_and_patient_admin_but_not_clinical_or_content(): void
    {
        $this->actingAs($this->user('recepcion'));
        $this->get('/admin/citas')->assertOk();
        $this->get('/admin/mensajes')->assertOk();
        $this->get('/admin/pacientes')->assertOk();
        $this->get('/admin/atenciones')->assertForbidden();
        $this->get('/admin/resultados')->assertForbidden();
        $this->get('/admin/blog')->assertForbidden();
        Livewire::test(PromotionManager::class)->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('href="'.route('admin.module', 'blog').'"', false);
    }

    public function test_editor_dashboard_hides_patient_data(): void
    {
        \App\Models\AppointmentRequest::create(['reference' => 'PG-TEST01', 'preferred_date' => now()->addDay(), 'preferred_time' => '09:00', 'patient_name' => 'Paciente Confidencial', 'patient_phone' => '0990000000']);
        $this->actingAs($this->user('editor'));
        $this->get('/admin')->assertOk()->assertDontSee('Paciente Confidencial')->assertDontSee('PG-TEST01');
    }

    public function test_inactive_user_cannot_log_in_and_is_logged_out(): void
    {
        $u = $this->user('admin', ['email' => 'inactivo@example.com', 'password' => Hash::make('Clave12345'), 'is_active' => false]);
        $this->post('/admin/login', ['email' => 'inactivo@example.com', 'password' => 'Clave12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'login_failed')->exists());

        $this->actingAs($u)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_login_records_audit_and_last_login(): void
    {
        $u = $this->user('editor', ['email' => 'ed@example.com', 'password' => Hash::make('Clave12345')]);
        $this->post('/admin/login', ['email' => 'ed@example.com', 'password' => 'Clave12345'])->assertRedirect('/admin');
        $this->assertNotNull($u->fresh()->last_login_at);
        $this->assertTrue(AuditLog::where('action', 'login')->where('user_id', $u->id)->exists());
    }

    public function test_admin_creates_user_with_strong_password(): void
    {
        $this->actingAs($this->user('admin'));
        Livewire::test(UserManager::class)->call('create')
            ->set('form.name', 'Recepción Uno')->set('form.email', 'Recep@Example.com')->set('form.role', 'recepcion')
            ->set('form.password', 'corta')->set('form.password_confirmation', 'corta')
            ->call('save')->assertHasErrors('form.password')
            ->set('form.password', 'Segura12345')->set('form.password_confirmation', 'Segura12345')
            ->call('save')->assertHasNoErrors();

        $u = User::where('email', 'recep@example.com')->sole();
        $this->assertSame('recepcion', $u->role);
        $this->assertTrue(Hash::check('Segura12345', $u->password));
        $this->assertTrue(AuditLog::where('action', 'created')->where('subject_type', 'User')->exists());

        // Editar sin contraseña conserva la actual
        Livewire::test(UserManager::class)->call('edit', $u->id)->set('form.name', 'Recepción Principal')->call('save')->assertHasNoErrors();
        $this->assertTrue(Hash::check('Segura12345', $u->fresh()->password));
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $me = $this->user('admin');
        $this->actingAs($me);
        Livewire::test(UserManager::class)->call('edit', $me->id)->set('form.role', 'editor')->call('save')->assertHasErrors('form.role');
        Livewire::test(UserManager::class)->call('toggle', $me->id, 'is_active');
        Livewire::test(UserManager::class)->set('confirmingDelete', $me->id)->call('delete');

        $me->refresh();
        $this->assertSame('admin', $me->role);
        $this->assertTrue($me->is_active);
    }

    public function test_last_active_admin_is_protected(): void
    {
        $me = $this->user('admin');
        $other = $this->user('admin');
        $this->actingAs($me);
        // Con dos administradores, se puede degradar al otro…
        Livewire::test(UserManager::class)->call('edit', $other->id)->set('form.role', 'editor')->call('save')->assertHasNoErrors();
        $this->assertSame('editor', $other->fresh()->role);
        $this->assertSame(1, User::activeAdmins()->count());
    }

    public function test_content_changes_are_audited(): void
    {
        $this->actingAs($this->user('editor'));
        $faq = Faq::first();
        Livewire::test(\App\Livewire\Admin\FaqManager::class)->call('toggle', $faq->id, 'is_active');
        $this->assertTrue(AuditLog::where(['action' => 'toggled', 'subject_type' => 'Faq', 'subject_id' => $faq->id])->exists());
    }

    public function test_roles_page_shows_matrix_and_log(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/roles')->assertOk()->assertSee('Matriz de acceso')->assertSee('Bitácora de actividad')->assertSee('Recepción');
        $this->get('/admin/usuarios')->assertOk()->assertSee('Nuevo usuario');
    }
}
