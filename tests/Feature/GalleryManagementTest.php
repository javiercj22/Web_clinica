<?php

namespace Tests\Feature;

use App\Livewire\Admin\GalleryManager;
use App\Models\GalleryImage;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GalleryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
    }

    public function test_photo_is_required_when_creating(): void
    {
        Livewire::test(GalleryManager::class)->call('create')
            ->set('form.title', 'Sala de espera')->set('form.area', 'Recepción')
            ->call('save')->assertHasErrors('photo');
    }

    public function test_upload_edit_hide_and_delete(): void
    {
        Livewire::test(GalleryManager::class)->call('create')
            ->set('form.title', 'Sala de espera nueva')->set('form.area', 'Recepción')
            ->set('photo', UploadedFile::fake()->image('sala.jpg', 1200, 900))
            ->call('save')->assertHasNoErrors();

        $img = GalleryImage::where('title', 'Sala de espera nueva')->sole();
        $this->assertFalse($img->is_demo);
        $this->assertSame(GalleryImage::max('sort'), $img->sort);
        Storage::disk('public')->assertExists(substr($img->image, 8));
        $this->get('/instalaciones')->assertSee('Sala de espera nueva');

        // Editar sin nueva foto conserva la imagen
        Livewire::test(GalleryManager::class)->call('edit', $img->id)->set('form.title', 'Sala renovada')->call('save')->assertHasNoErrors();
        $this->assertSame($img->image, $img->fresh()->image);

        Livewire::test(GalleryManager::class)->call('toggle', $img->id, 'is_active');
        $this->get('/instalaciones')->assertDontSee('Sala renovada');

        Livewire::test(GalleryManager::class)->set('confirmingDelete', $img->id)->call('delete');
        $this->assertModelMissing($img);
        Storage::disk('public')->assertMissing(substr($img->image, 8));
    }

    public function test_reorder_swaps_positions(): void
    {
        [$a, $b] = GalleryImage::orderBy('sort')->take(2)->get();
        Livewire::test(GalleryManager::class)->call('move', $b->id, -1);
        $this->assertTrue($b->fresh()->sort < $a->fresh()->sort);
    }

    public function test_demo_images_are_never_deleted_from_disk(): void
    {
        $demo = GalleryImage::where('image', 'like', 'images/demo/%')->first();
        $this->assertNotNull($demo);
        Livewire::test(GalleryManager::class)->set('confirmingDelete', $demo->id)->call('delete');
        $this->assertFileExists(public_path($demo->image));
    }

    public function test_page_renders(): void
    {
        $this->get('/admin/galeria')->assertOk()->assertSee('Módulo funcional')->assertSee('Subir foto');
    }
}
