<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppointmentManager;
use App\Livewire\AppointmentWizard;
use App\Livewire\ContactForm;
use App\Mail\NoticeMail;
use App\Models\AppointmentRequest;
use App\Models\Professional;
use App\Models\User;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Professional $pro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        RateLimiter::clear('appointment:127.0.0.1');
        RateLimiter::clear('contact:127.0.0.1');
        Mail::fake();
        config(['clinic.notifications.email' => 'recepcion@pradogomez.test']);
        $this->pro = Professional::where('is_active', true)->whereNotNull('specialty_id')->firstOrFail();
    }

    private function monday(): string
    {
        $d = CarbonImmutable::now(Availability::TZ)->addDay();
        while ($d->dayOfWeekIso !== 1) {
            $d = $d->addDay();
        }

        return $d->toDateString();
    }

    private function book(string $name = 'María Pérez', string $email = 'maria@correo.test'): void
    {
        Livewire::test(AppointmentWizard::class)
            ->call('selectSpecialty', $this->pro->specialty_id)->call('selectProfessional', $this->pro->id)
            ->call('selectDate', $this->monday())->set('time', '09:00')
            ->set('name', $name)->set('phone', '0991234567')->set('email', $email)->set('consent', true)
            ->call('submit')->assertHasNoErrors();
    }

    public function test_new_appointment_notifies_clinic_without_patient_data_and_patient(): void
    {
        $this->book();
        $ref = AppointmentRequest::sole()->reference;

        Mail::assertQueued(NoticeMail::class, function (NoticeMail $m) use ($ref) {
            if (! $m->hasTo('recepcion@pradogomez.test')) {
                return false;
            }
            $html = $m->render();

            return ! str_contains($html, $ref) && ! str_contains($html, 'María') && ! str_contains($html, '0991234567') && ! str_contains($html, 'maria@correo.test');
        });
        Mail::assertQueued(NoticeMail::class, fn (NoticeMail $m) => $m->hasTo('maria@correo.test') && str_contains($m->render(), 'portal privado') && ! str_contains($m->render(), $ref));
    }

    public function test_patient_name_cannot_inject_markdown(): void
    {
        $this->book('[clic](https://malo.test) Pérez');
        Mail::assertQueued(NoticeMail::class, fn (NoticeMail $m) => $m->hasTo('maria@correo.test') && ! str_contains($m->render(), 'malo.test'));
    }

    public function test_status_changes_notify_patient(): void
    {
        $this->book();
        $a = AppointmentRequest::sole();
        Mail::fake();
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(AppointmentManager::class)->call('open', $a->id)->call('confirm');

        Mail::assertQueued(NoticeMail::class, fn (NoticeMail $m) => $m->hasTo('maria@correo.test') && str_contains($m->render(), 'portal privado') && ! str_contains($m->render(), $a->reference));
        Mail::assertQueuedCount(1);
    }

    public function test_no_patient_email_means_only_clinic_notice(): void
    {
        $this->book(email: '');
        Mail::assertQueuedCount(1);
        Mail::assertQueued(NoticeMail::class, fn (NoticeMail $m) => $m->hasTo('recepcion@pradogomez.test'));
    }

    public function test_contact_message_notifies_clinic_but_not_for_bots(): void
    {
        $form = fn () => Livewire::test(ContactForm::class)->set('name', 'Ana Ruiz')->set('email', 'ana@correo.test')
            ->set('subject', 'Consulta de horarios')->set('message', 'Quisiera saber los horarios de atención del sábado.');

        $form()->set('website', 'http://spam.test')->call('send');
        Mail::assertNothingQueued();

        $form()->call('send')->assertHasNoErrors();
        Mail::assertQueued(NoticeMail::class, fn (NoticeMail $m) => $m->hasTo('recepcion@pradogomez.test') && ! str_contains($m->render(), 'Quisiera saber'));
    }

    public function test_without_clinic_address_nothing_is_sent_to_clinic(): void
    {
        config(['clinic.notifications.email' => null, 'clinic.contact.email' => null]);
        $this->book(email: '');
        Mail::assertNothingQueued();
        $this->assertSame(1, AppointmentRequest::count());
    }
}
