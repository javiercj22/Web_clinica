<?php

namespace Tests\Feature;

use App\Livewire\Admin\PatientShow;
use App\Mail\NoticeMail;
use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\DocumentAccessLog;
use App\Models\LabExam;
use App\Models\Patient;
use App\Models\PatientAccount;
use App\Models\PatientDocument;
use App\Models\PatientGuardian;
use App\Models\User;
use App\Notifications\PortalNotice;
use App\Support\LabWorkflow;
use App\Support\PatientNotifier;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private Patient $ana;

    private Patient $beto;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DemoContentSeeder::class);
        $this->ana = Patient::create(['id_type' => 'cedula', 'id_number' => PatientsTest::cedula('171003406'), 'first_name' => 'Ana', 'last_name' => 'Portal', 'birth_date' => '1990-02-03', 'sex' => 'femenino', 'email' => 'ana@ejemplo.test', 'identity_verified_at' => now()]);
        $this->beto = Patient::create(['id_type' => 'cedula', 'id_number' => PatientsTest::cedula('010203040'), 'first_name' => 'Beto', 'last_name' => 'Ajeno', 'birth_date' => '1985-01-01', 'sex' => 'masculino', 'email' => 'beto@ejemplo.test', 'identity_verified_at' => now()]);
    }

    private function account(Patient $p, string $password = 'Clave12345ab'): PatientAccount
    {
        return PatientAccount::create(['patient_id' => $p->id, 'email' => $p->email, 'password' => $password, 'activated_at' => now(), 'email_verified_at' => now()]);
    }

    private function loginAs(Patient $p): PatientAccount
    {
        $acc = $this->account($p);
        $this->post(route('portal.login.store'), ['email' => $acc->email, 'password' => 'Clave12345ab'])->assertRedirect(route('portal.dashboard'));

        return $acc;
    }

    /** Orden con un examen publicado y otro pendiente de validación para el paciente. */
    private function results(Patient $p): array
    {
        $lab = User::factory()->create(['role' => 'laboratorio']);
        $val = User::factory()->create(['role' => 'validador']);
        $e1 = LabExam::create(['code' => 'X-'.$p->id.'1', 'name' => 'Examen publicado demo', 'category' => 'otros', 'sample_type' => 'suero']);
        $e2 = LabExam::create(['code' => 'X-'.$p->id.'2', 'name' => 'Examen pendiente demo', 'category' => 'otros', 'sample_type' => 'suero']);
        $order = LabWorkflow::createOrder($lab, $p, [$e1->id, $e2->id], null, null, 'normal', null);
        foreach ($order->items as $item) {
            LabWorkflow::receiveSample($lab, $order, [$item->id], 'suero');
            LabWorkflow::startProcessing($lab, $item->fresh());
            LabWorkflow::uploadResult($lab, $item->fresh(), UploadedFile::fake()->createWithContent('r.pdf', "%PDF-1.4\n%demo\n%%EOF"), now()->toDateString());
        }
        [$pub, $pending] = $order->items()->orderBy('id')->get()->all();
        LabWorkflow::validate($val, $pub);
        LabWorkflow::publish($val, $pub->fresh());

        return [$pub->fresh(), $pending->fresh()];
    }

    public function test_invitation_requires_verified_identity_and_activation_checks_identity(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        $this->beto->update(['identity_verified_at' => null]);
        Livewire::test(PatientShow::class, ['patientId' => $this->beto->id])->set('tab', 'portal')->call('invitePortal');
        $this->assertSame(0, PatientAccount::count());

        Livewire::test(PatientShow::class, ['patientId' => $this->ana->id])->set('tab', 'portal')->call('invitePortal');
        $token = null;
        Mail::assertQueued(NoticeMail::class, function (NoticeMail $m) use (&$token) {
            preg_match('#/portal/activar/([A-Za-z0-9]{64})#', $m->actionUrl, $x);
            $token = $x[1] ?? null;

            return $m->hasTo('ana@ejemplo.test');
        });
        $this->assertNotNull($token);
        $this->assertNotSame($token, PatientAccount::sole()->activation_token_hash, 'el token se guarda con hash');
        auth()->logout();

        // Sólo con el enlace no basta: hay que acertar documento y fecha de nacimiento.
        $this->post(route('portal.activate.store', $token), ['id_number' => $this->beto->id_number, 'birth_date' => '1990-02-03', 'password' => 'Clave12345ab', 'password_confirmation' => 'Clave12345ab', 'terms' => '1'])
            ->assertSessionHasErrors('id_number');
        $this->assertGuest('patient');
        $this->post(route('portal.activate.store', $token), ['id_number' => $this->ana->id_number, 'birth_date' => '1990-02-03', 'password' => 'Clave12345ab', 'password_confirmation' => 'Clave12345ab', 'terms' => '1'])
            ->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticated('patient');
        $this->assertNotNull(PatientAccount::sole()->activated_at);
        $this->assertNull(PatientAccount::sole()->activation_token_hash, 'el enlace es de un solo uso');
    }

    public function test_activation_link_locks_after_five_failed_attempts(): void
    {
        $token = str_repeat('a', 64);
        PatientAccount::create(['patient_id' => $this->ana->id, 'email' => $this->ana->email, 'activation_token_hash' => hash('sha256', $token), 'activation_expires_at' => now()->addDay()]);
        foreach (range(1, 5) as $i) {
            $this->post(route('portal.activate.store', $token), ['id_number' => '0000000000', 'birth_date' => '1990-02-03', 'password' => 'Clave12345ab', 'password_confirmation' => 'Clave12345ab', 'terms' => '1']);
        }
        $this->get(route('portal.activate', $token))->assertSee('no es válida');
    }

    public function test_login_is_rate_limited_and_generic(): void
    {
        $this->account($this->ana);
        foreach (range(1, 5) as $i) {
            $this->post(route('portal.login.store'), ['email' => 'ana@ejemplo.test', 'password' => 'incorrecta1'])->assertSessionHasErrors('email');
        }
        $this->post(route('portal.login.store'), ['email' => 'ana@ejemplo.test', 'password' => 'Clave12345ab'])->assertSessionHasErrors('email');
        $this->assertGuest('patient');
        $this->assertTrue(AuditLog::where('action', 'portal_login_failed')->exists());
    }

    public function test_patient_sees_only_own_published_results_even_tampering_ids(): void
    {
        [$pub, $pending] = $this->results($this->ana);
        [$betoPub] = $this->results($this->beto);
        $this->loginAs($this->ana);

        $this->get(route('portal.results'))->assertOk()->assertSee('Examen publicado demo')->assertSee('En procesamiento')->assertDontSee($betoPub->order->code);
        $this->get(route('portal.results.file', [$pub, 'descargar']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, DocumentAccessLog::whereNotNull('patient_account_id')->count());

        // Pendiente de validación: no se sirve. Resultado de otro paciente: 404 aunque se cambie el id en la URL.
        $this->get(route('portal.results.file', [$pending, 'ver']))->assertNotFound();
        $this->get(route('portal.results.file', [$betoPub, 'ver']))->assertNotFound();
        $this->get('/portal/resultados/'.($betoPub->id).'/descargar')->assertNotFound();
        $this->post(route('portal.subject'), ['patient' => $this->beto->id])->assertForbidden();
    }

    public function test_revoked_result_is_no_longer_available(): void
    {
        [$pub] = $this->results($this->ana);
        LabWorkflow::revoke(User::factory()->create(['role' => 'validador']), $pub, 'Revocado en prueba');
        $this->loginAs($this->ana);
        $this->get(route('portal.results.file', [$pub, 'ver']))->assertNotFound();
    }

    public function test_verified_guardian_can_consult_ward_until_revoked(): void
    {
        [$wardPub] = $this->results($this->beto);
        $g = PatientGuardian::create(['guardian_patient_id' => $this->ana->id, 'ward_patient_id' => $this->beto->id, 'relationship' => 'tutor', 'evidence' => 'Sentencia de tutela ficticia', 'verified_at' => now()]);
        $this->loginAs($this->ana);
        $this->get(route('portal.results.file', [$wardPub, 'ver']))->assertOk();
        $this->post(route('portal.subject'), ['patient' => $this->beto->id])->assertRedirect();
        $this->get(route('portal.results'))->assertSee($wardPub->order->code);

        $g->update(['revoked_at' => now()]);
        $this->get(route('portal.results.file', [$wardPub, 'ver']))->assertNotFound();
        $this->get(route('portal.results'))->assertDontSee($wardPub->order->code);
    }

    public function test_only_documents_enabled_for_patient_are_served(): void
    {
        $acc = $this->loginAs($this->ana);
        Storage::disk('local')->put('patients/x.pdf', "%PDF-1.4\n%%EOF");
        $base = ['patient_id' => $this->ana->id, 'title' => 'Doc demo', 'category' => 'informe', 'path' => 'patients/x.pdf', 'original_name' => 'x.pdf', 'mime' => 'application/pdf', 'size' => 10, 'sha256' => hash('sha256', "%PDF-1.4\n%%EOF")];
        $hidden = PatientDocument::create($base + ['visible_to_patient' => false]);
        $shown = PatientDocument::create($base + ['visible_to_patient' => true]);
        $this->get(route('portal.documents.file', [$hidden, 'ver']))->assertNotFound();
        $this->get(route('portal.documents.file', [$shown, 'ver']))->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        Storage::disk('local')->put('patients/x.pdf', 'alterado');
        $this->get(route('portal.documents.file', [$shown, 'descargar']))->assertStatus(409);
    }

    public function test_guards_are_separated(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->get(route('portal.dashboard'))->assertRedirect(route('portal.login'));

        auth()->logout();
        $this->loginAs($this->ana);
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_portal_inbox_receives_internal_notice_only_for_recipient(): void
    {
        $account = $this->loginAs($this->ana);
        $other = $this->account($this->beto);
        PatientNotifier::administrative($this->ana, 'Aviso del centro', 'Mensaje ficticio exclusivo');
        $this->assertSame(1, $account->unreadNotifications()->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->get(route('portal.notifications'))->assertOk()->assertSee('Mensaje ficticio exclusivo');
        $this->assertSame(0, $account->unreadNotifications()->count());
    }

    public function test_reminders_are_private_and_once_per_slot(): void
    {
        Notification::fake();
        $acc = $this->account($this->ana);
        $a = AppointmentRequest::create(['patient_id' => $this->ana->id, 'reference' => 'PG-TEST01', 'preferred_date' => today()->addDay(), 'preferred_time' => '09:00', 'patient_name' => 'Demo', 'patient_phone' => '0990000000', 'status' => 'cancelled']);
        $this->artisan('clinic:reminders')->assertSuccessful();
        Notification::assertNothingSent();
        $a->update(['status' => 'confirmed']);
        $this->artisan('clinic:reminders')->assertSuccessful();
        $this->artisan('clinic:reminders')->assertSuccessful();
        Notification::assertSentToTimes($acc, PortalNotice::class, 1);
        Notification::assertSentTo($acc, PortalNotice::class, function ($notice) use ($acc) {
            $html = $notice->toMail($acc)->render();

            return $notice->kind === 'reminder' && ! str_contains($html, '09:00') && ! str_contains($html, 'PG-TEST01');
        });
        $first = Notification::sent($acc, PortalNotice::class)->first();
        $this->assertTrue($first->shouldSend($acc->refresh(), 'mail'));
        $a->update(['status' => 'rescheduled', 'preferred_time' => '11:00']);
        $this->assertFalse($first->shouldSend($acc, 'mail'));
        $this->artisan('clinic:reminders')->assertSuccessful();
        Notification::assertSentToTimes($acc, PortalNotice::class, 2);
    }

    public function test_staff_notices_require_permission_and_do_not_email_private_text(): void
    {
        Notification::fake();
        $acc = $this->account($this->ana);
        $this->actingAs(User::factory()->create(['role' => 'medico']));
        Livewire::test(PatientShow::class, ['patientId' => $this->ana->id])->call('sendNotice')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(PatientShow::class, ['patientId' => $this->ana->id])->set('tab', 'portal')->assertSee('Aviso administrativo')
            ->set('noticeText', 'Actualizar teléfono')->call('sendNotice')->assertHasNoErrors();
        Notification::assertSentTo($acc, PortalNotice::class, function ($notice) use ($acc) {
            $allowed = $notice->shouldSend($acc->refresh(), 'mail');
            $acc->update(['is_active' => false]);

            return $allowed && ! $notice->shouldSend($acc, 'mail') && ! str_contains($notice->toMail($acc)->render(), 'Actualizar teléfono');
        });
    }

    public function test_publication_notifies_without_clinical_details(): void
    {
        Notification::fake();
        $acc = $this->account($this->ana);
        $this->results($this->ana);
        Notification::assertSentTo($acc, PortalNotice::class, function (PortalNotice $n, array $channels) use ($acc) {
            $mail = $n->toMail($acc)->render();

            return in_array('mail', $channels) && in_array('database', $channels)
                && ! str_contains($mail, 'Examen publicado demo') && str_contains($mail, 'portal');
        });
    }

    public function test_password_change_invalidates_other_sessions_and_reset_does_not_reveal_accounts(): void
    {
        Mail::fake();
        $acc = $this->loginAs($this->ana);
        $other = clone $this;
        $this->put(route('portal.password.change'), ['current_password' => 'Clave12345ab', 'password' => 'NuevaClave123', 'password_confirmation' => 'NuevaClave123'])->assertSessionHasNoErrors();
        $this->get(route('portal.dashboard'))->assertOk();
        // Una sesión con el hash anterior queda invalidada.
        $this->withSession(['portal.pw' => hash('sha256', 'viejo')])->get(route('portal.dashboard'))->assertRedirect(route('portal.login'));

        auth('patient')->logout();
        $this->post(route('portal.password.email'), ['email' => 'nadie@ejemplo.test'])->assertSessionHas('status');
        $this->post(route('portal.password.email'), ['email' => 'ana@ejemplo.test'])->assertSessionHas('status');
        Mail::assertQueued(NoticeMail::class, fn ($m) => $m->hasTo('ana@ejemplo.test'));
        Mail::assertNotQueued(NoticeMail::class, fn ($m) => $m->hasTo('nadie@ejemplo.test'));
    }
}
