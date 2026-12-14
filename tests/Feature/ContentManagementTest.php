<?php

namespace Tests\Feature;

use App\Livewire\Admin\FaqManager;
use App\Livewire\Admin\PostManager;
use App\Livewire\Admin\ProfessionalManager;
use App\Livewire\Admin\PromotionManager;
use App\Models\Faq;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Promotion;
use App\Models\Specialty;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_sanitizer_keeps_safe_markup_and_strips_dangerous_content(): void
    {
        $dirty = '<h2 onclick="x()">Título</h2><p style="color:red">Hola <strong>mundo</strong><script>alert(1)</script></p>'
            .'<a href="javascript:alert(1)">malo</a><a href="https://example.com">bueno</a><img src=x onerror=alert(1)><iframe src="https://evil.test"></iframe><div>texto</div>';
        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<h2>Título</h2>', $clean);
        $this->assertStringContainsString('<strong>mundo</strong>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('texto', $clean);
        foreach (['script', 'onclick', 'onerror', 'javascript:', 'iframe', '<img', 'style=', '<div'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
    }

    public function test_faq_crud_and_reorder(): void
    {
        $c = Livewire::test(FaqManager::class)
            ->call('create')->set('form.question', '¿Atienden los sábados?')->set('form.answer', 'Sí, en horario de mañana.')->call('save')->assertHasNoErrors();
        $faq = Faq::where('question', '¿Atienden los sábados?')->sole();
        $this->assertSame(Faq::max('sort'), $faq->sort);

        $c->call('move', $faq->id, -1);
        $this->assertSame(Faq::max('sort') - 1, $faq->fresh()->sort);

        $c->call('toggle', $faq->id, 'is_active');
        $this->assertFalse($faq->fresh()->is_active);
        $this->get('/')->assertDontSee('¿Atienden los sábados?');

        $c->set('confirmingDelete', $faq->id)->call('delete');
        $this->assertModelMissing($faq);
    }

    public function test_faq_validation_and_toggle_whitelist(): void
    {
        Livewire::test(FaqManager::class)->call('create')->set('form.question', 'x')->call('save')->assertHasErrors(['form.question', 'form.answer']);
        $id = Faq::first()->id;
        Livewire::test(FaqManager::class)->call('toggle', $id, 'sort')->assertStatus(400);
    }

    public function test_promotion_with_image_and_validity_window(): void
    {
        Storage::fake('public');
        Livewire::test(PromotionManager::class)
            ->call('create')
            ->set('form.title', 'Chequeo preventivo')->set('form.summary', 'Consulta y exámenes básicos a precio especial.')
            ->set('form.price', '25.50')->set('form.starts_at', now()->toDateString())->set('form.ends_at', now()->addMonth()->toDateString())
            ->set('photo', UploadedFile::fake()->image('promo.jpg', 800, 600))
            ->call('save')->assertHasNoErrors();

        $p = Promotion::where('title', 'Chequeo preventivo')->sole();
        $this->assertFalse($p->is_demo);
        $this->assertStringStartsWith('storage/promotions/', $p->image);
        Storage::disk('public')->assertExists(substr($p->image, 8));
        $this->assertTrue(Promotion::current()->whereKey($p->id)->exists());
        $this->get('/promociones')->assertSee('Chequeo preventivo');

        Livewire::test(PromotionManager::class)->call('create')
            ->set('form.title', 'Fechas mal')->set('form.summary', 'Resumen suficientemente largo.')
            ->set('form.starts_at', '2027-02-01')->set('form.ends_at', '2027-01-01')
            ->call('save')->assertHasErrors('form.ends_at');

        Livewire::test(PromotionManager::class)->set('confirmingDelete', $p->id)->call('delete');
        Storage::disk('public')->assertMissing(substr($p->image, 8));
    }

    public function test_upload_rejects_non_images(): void
    {
        Storage::fake('public');
        Livewire::test(ProfessionalManager::class)->call('create')
            ->set('form.name', 'Dra. Prueba')->set('form.specialty_id', Specialty::first()->id)
            ->set('photo', UploadedFile::fake()->create('virus.php', 10, 'application/x-php'))
            ->call('save')->assertHasErrors('photo');
        $this->assertFalse(Professional::where('name', 'Dra. Prueba')->exists());
    }

    public function test_professional_crud_reaches_public_team_page(): void
    {
        $spec = Specialty::where('is_active', true)->first();
        Livewire::test(ProfessionalManager::class)->call('create')
            ->set('form.name', 'Dra. Ana Ejemplo')->set('form.specialty_id', $spec->id)->set('form.title', 'Pediatra')
            ->call('save')->assertHasNoErrors();
        $pro = Professional::where('name', 'Dra. Ana Ejemplo')->sole();
        $this->assertFalse($pro->is_demo);
        $this->get('/equipo-medico')->assertSee('Dra. Ana Ejemplo');

        Livewire::test(ProfessionalManager::class)->call('edit', $pro->id)->set('form.name', 'Dra. Ana Editada')->call('save');
        $this->assertSame('Dra. Ana Editada', $pro->fresh()->name);
    }

    public function test_post_draft_publish_schedule_and_sanitized_body(): void
    {
        $body = '<p>Contenido de prueba suficientemente largo para pasar la validación mínima.</p><script>alert(1)</script>';
        Livewire::test(PostManager::class)->call('create')
            ->set('form.title', 'Cuida tu corazón')->set('form.category', 'Prevención')
            ->set('form.excerpt', 'Consejos sencillos para la salud cardiovascular.')->set('form.body', $body)
            ->call('save')->assertHasNoErrors();

        $post = Post::where('title', 'Cuida tu corazón')->sole();
        $this->assertNull($post->published_at);
        $this->assertStringNotContainsString('script', $post->body);
        $this->get('/blog/'.$post->slug)->assertNotFound();

        Livewire::test(PostManager::class)->call('edit', $post->id)
            ->set('form.publish', true)->assertSet('form.published_at', now()->toDateString())->call('save');
        $this->get('/blog/'.$post->slug)->assertOk()->assertSee('Cuida tu corazón');

        Livewire::test(PostManager::class)->call('edit', $post->id)
            ->set('form.published_at', now()->addWeek()->toDateString())->call('save');
        $this->assertTrue($post->fresh()->published_at->isFuture());
        $this->get('/blog/'.$post->slug)->assertNotFound();
    }

    public function test_legacy_body_is_sanitized_on_render(): void
    {
        $post = Post::published()->first();
        $post->update(['body' => '<p>Seguro</p><script>alert("xss")</script>']);
        $this->get('/blog/'.$post->slug)->assertOk()->assertSee('Seguro')->assertDontSee('alert("xss")', false);
    }

    public function test_module_pages_render(): void
    {
        foreach (['profesionales', 'promociones', 'blog', 'preguntas'] as $m) {
            $this->get("/admin/$m")->assertOk()->assertSee('Módulo funcional');
        }
    }
}
