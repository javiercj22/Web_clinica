<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PageViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_counts_anonymous_visits_and_excludes_bots_staff_and_dnt(): void
    {
        $browser = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130'];
        $this->get('/', $browser);
        $this->get('/', $browser);
        $this->get('/contacto', $browser);
        $this->get('/', ['User-Agent' => 'Googlebot/2.1']);
        $this->get('/', $browser + ['DNT' => '1']);
        $this->get('/no-existe', $browser);
        $this->actingAs(User::factory()->create())->get('/', $browser);

        $this->assertSame(['/' => 2, '/contacto' => 1], DB::table('page_views')->pluck('views', 'path')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(['id', 'day', 'path', 'views'], array_keys((array) DB::table('page_views')->first()));
    }

    public function test_dashboard_shows_visits(): void
    {
        DB::table('page_views')->insert(['day' => now('America/Guayaquil')->toDateString(), 'path' => '/', 'views' => 1234]);
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk()->assertSee('1.234');
    }
}
