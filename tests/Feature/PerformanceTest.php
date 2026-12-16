<?php

namespace Tests\Feature;

use App\Support\ImageOptimizer;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_images_are_resized_and_converted_to_webp(): void
    {
        Storage::fake('public');
        $path = ImageOptimizer::store(UploadedFile::fake()->image('foto.jpg', 4000, 2000), 'gallery');

        $this->assertStringStartsWith('storage/gallery/', $path);
        $this->assertStringEndsWith('.webp', $path);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get(substr($path, 8)));
        $this->assertSame([1920, 960], [$w, $h]);
    }

    /** Evita regresiones N+1: cada página pública usa un número acotado de consultas. */
    public function test_public_pages_use_bounded_queries(): void
    {
        $this->seed(DemoContentSeeder::class);
        foreach (['/', '/especialidades', '/equipo-medico', '/promociones', '/instalaciones', '/blog', '/agendar-cita'] as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($url)->assertOk();
            $this->assertLessThanOrEqual(15, count(DB::getQueryLog()), "$url hace demasiadas consultas");
        }
    }
}
