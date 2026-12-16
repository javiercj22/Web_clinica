<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppointmentManager;
use App\Livewire\Admin\MessageManager;
use App\Livewire\AppointmentWizard;
use App\Livewire\ContactForm;
use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Models\Professional;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AppointmentAndMessagesTest extends TestCase
{
    use RefreshDatabase;

    private Professional $pro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        RateLimiter::clear('appointment:127.0.0.1');
        RateLimiter::clear('contact:127.0.0.1');
        $this->pro = Professional::where('is_active', true)->whereNotNull('specialty_id')->firstOrFail();
    }

    private function wizard(string $time = '09:00')
    {
        $c = Livewire::test(AppointmentWizard::class);
        $date = $c->instance()->days->first()->toDateString();

        return $c->call('selectSpecialty', $this->pro->specialty_id)
            ->call('selectProfessional', $this->pro->id)
            ->call('selectDate', $date)
            ->call('selectTime', $time)
            ->set('name', 'Paciente Prueba')->set('phone', '0991234567')->set('consent', true)
            ->call('review');
    }

    public function test_wizard_persists_pending_request_with_history(): void
    {
        $this->wizard()->call('submit')->assertSet('submitted', true)->assertHasNoErrors();

        $a = AppointmentRequest::sole();
        $this->assertSame('pending', $a->status);
        $this->assertSame($this->pro->id, $a->professional_id);
        $this->assertStringStartsWith('PG-', $a->reference);
        $this->assertNotNull($a->consent_at);
        $this->assertCount(1, $a->history);
    }

    public function test_taken_slot_cannot_be_requested_twice(): void
    {
        $this->wizard()->call('submit');
        $second = $this->wizard();
        // El horario ya aparece como no disponible…
        $this->assertFalse($second->instance()->slots['09:00']);
        // …y aunque se fuerce desde el cliente, el servidor lo rechaza.
        $second->set('time', '09:00')->call('submit')->assertHasErrors('time')->assertSet('submitted', false);
        $this->assertSame(1, AppointmentRequest::count());
    }

    public function test_server_revalidates_tampered_state(): void
    {
        $this->wizard()->set('time', '23:59')->call('submit')->assertHasErrors('time');
        $this->wizard()->set('date', '2020-01-01')->call('submit')->assertHasErrors('date');
        $this->wizard()->set('consent', false)->call('submit')->assertHasErrors('consent');
        $this->assertSame(0, AppointmentRequest::count());
    }

    public function test_contact_form_stores_message_and_ignores_bots(): void
    {
        Livewire::test(ContactForm::class)
            ->set('name', 'Ana Prueba')->set('email', 'ana@example.com')->set('subject', 'Horarios')->set('message', 'Quisiera saber los horarios.')
            ->call('send')->assertSet('sent', true);
        Livewire::test(ContactForm::class)
            ->set('name', 'Bot')->set('email', 'bot@example.com')->set('subject', 'Spam')->set('message', 'Compra ahora mismo.')->set('website', 'http://spam.test')
            ->call('send')->assertSet('sent', true);

        $this->assertSame(1, ContactMessage::count());
        $this->assertSame('new', ContactMessage::first()->status);
    }

    public function test_admin_confirms_reschedules_and_cancels(): void
    {
        $this->wizard()->call('submit');
        $a = AppointmentRequest::sole();
        $user = User::factory()->create();
        $this->actingAs($user);

        $date = now('America/Guayaquil')->addDays(3);
        while ($date->isWeekend()) {
            $date = $date->addDay();
        }
        $date = $date->toDateString();
        Livewire::test(AppointmentManager::class)
            ->call('open', $a->id)->call('confirm')
            ->call('startReschedule')->set('newDate', $date)->set('newTime', '10:30')->call('reschedule')->assertHasNoErrors()
            ->call('cancel');

        $a->refresh();
        $this->assertSame('cancelled', $a->status);
        $this->assertSame('10:30', $a->preferred_time);
        $this->assertSame($user->id, $a->handled_by);
        $this->assertSame(['pending', 'confirmed', 'rescheduled', 'cancelled'], $a->history()->reorder('id')->pluck('to_status')->all());
    }

    public function test_reschedule_rejects_occupied_slot(): void
    {
        $this->wizard('09:00')->call('submit');
        $this->wizard('10:00')->call('submit');
        [$first, $second] = AppointmentRequest::orderBy('id')->get();
        $this->actingAs(User::factory()->create());

        Livewire::test(AppointmentManager::class)
            ->call('open', $second->id)->call('startReschedule')
            ->set('newDate', $first->preferred_date->toDateString())->set('newTime', '09:00')
            ->call('reschedule')->assertHasErrors('newTime');
        $this->assertSame('10:00', $second->fresh()->preferred_time);
    }

    public function test_message_inbox_marks_read_and_archives(): void
    {
        $m = ContactMessage::create(['name' => 'Ana', 'email' => 'ana@example.com', 'subject' => 'Hola', 'message' => 'Mensaje de prueba.']);
        $this->actingAs(User::factory()->create());

        Livewire::test(MessageManager::class)->call('open', $m->id)->assertSee('Mensaje de prueba.')
            ->call('setStatus', $m->id, 'archived');
        $this->assertSame('archived', $m->fresh()->status);
        $this->assertNotNull($m->fresh()->read_at);
    }

    public function test_admin_pages_render_with_real_data_and_require_login(): void
    {
        $this->get('/admin/citas')->assertRedirect('/admin/login');
        $this->wizard()->call('submit');
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk()->assertSee(AppointmentRequest::sole()->reference);
        $this->get('/admin/citas')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/admin/mensajes')->assertOk();
    }
}
