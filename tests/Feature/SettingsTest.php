<?php

namespace Tests\Feature;

use App\Livewire\Admin\PersonalizationManager;
use App\Livewire\Admin\SettingsManager;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget(Settings::CACHE_KEY);
        $this->seed(DemoContentSeeder::class);
    }

    public function test_admin_updates_contact_data_shown_on_public_site(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(SettingsManager::class)
            ->set('form.phone', '+593 7 123 4567')->set('form.email', 'info@pradogomez.test')->set('form.city', 'Machala')
            ->call('addHours')->set('form.hours.0.days', 'Lunes a viernes')->set('form.hours.0.hours', '08:00 – 18:00')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('+593 7 123 4567', Setting::find('contact.phone')->value);
        // Simula una nueva petición: los ajustes se aplican desde la base de datos.
        config(['clinic.contact.phone' => null]);
        Settings::apply();
        $this->get('/contacto')->assertOk()->assertSee('+593 7 123 4567')->assertSee('info@pradogomez.test')->assertSee('Lunes a viernes');
    }

    public function test_unsafe_links_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(SettingsManager::class)
            ->set('form.maps_embed_url', 'https://evil.test/maps/embed?x=1')
            ->set('form.facebook', 'javascript:alert(1)')
            ->set('form.whatsapp', '+593 99 123')
            ->call('save')->assertHasErrors(['form.maps_embed_url', 'form.facebook', 'form.whatsapp']);
        $this->assertSame(0, Setting::count());
    }

    public function test_empty_fields_become_null_to_show_pending(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(SettingsManager::class)->set('form.phone', '')->call('save')->assertHasNoErrors();
        $this->assertNull(Setting::find('contact.phone')->value);
    }

    public function test_personalization_changes_home_and_meta(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(PersonalizationManager::class)
            ->set('form.title', 'Cuidamos de ti')->set('form.highlight', 'cada día.')
            ->set('form.announcement', 'Atención normal en feriados')
            ->set('form.description', 'Centro de especialidades en Prado Gómez con atención médica integral para toda la familia.')
            ->set('form.show_blog', false)
            ->call('save')->assertHasNoErrors();

        $this->get('/')->assertOk()->assertSee('Cuidamos de ti')->assertSee('cada día.')->assertSee('Atención normal en feriados')
            ->assertSee('atención médica integral para toda la familia', false)->assertDontSee('Información para cuidarte mejor.');
    }

    public function test_settings_whitelist_and_permissions(): void
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        Settings::save(['app.key' => 'x']);
    }

    public function test_only_admin_can_edit_settings(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get('/admin/configuracion')->assertForbidden();
        $this->get('/admin/personalizacion')->assertForbidden();
        Livewire::test(SettingsManager::class)->assertForbidden();
    }
}
