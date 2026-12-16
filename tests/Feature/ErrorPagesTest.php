<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_branded_404_and_403(): void
    {
        $this->get('/pagina-que-no-existe')->assertNotFound()->assertSee('No encontramos esta página')->assertSee('911');
        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->get('/admin/citas')->assertForbidden()->assertSee('No tienes acceso a esta sección');
    }
}
