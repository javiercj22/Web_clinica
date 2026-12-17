<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Patient;
use App\Models\Professional;
use App\Models\User;
use App\Support\ActivityReport;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_types(): void
    {
        $this->seed(DemoContentSeeder::class);
        foreach (['admin' => 9, 'superadmin' => 9, 'medico' => 8, 'laboratorio' => 4, 'validador' => 4] as $role => $count) {
            $user = User::factory()->create(compact('role'));
            $this->actingAs($user);
            $this->get('/admin?meses=3')->assertOk()->assertSee('Evolución mensual');
            $this->assertCount($count, ActivityReport::types($user));
            foreach (ActivityReport::types($user) as $type => $title) {
                $this->get('/admin/reportes?tipo='.$type)->assertOk()->assertSee($title);
            }
            $this->get('/admin/arquitectura')->assertStatus($role === 'superadmin' ? 200 : 403);
        }
        foreach (['recepcion', 'editor', 'medico', 'laboratorio'] as $role) {
            $this->actingAs(User::factory()->create(compact('role')));
            $this->get('/admin/reportes?tipo=pacientes')->assertForbidden();
            $this->get('/admin/reportes/exportar/pdf?tipo=pacientes')->assertForbidden();
        }
    }

    public function test_doctor_sees_only_own_figures(): void
    {
        $this->seed(DemoContentSeeder::class);
        $pros = Professional::take(2)->get();
        foreach ($pros as $pro) {
            AppointmentRequest::create(['professional_id' => $pro->id, 'reference' => 'PG-TEST'.$pro->id, 'preferred_date' => today(), 'preferred_time' => '10:00', 'patient_name' => 'Demo', 'patient_phone' => '0990000000', 'status' => 'confirmed']);
        }
        $this->actingAs(User::factory()->create(['role' => 'medico', 'professional_id' => $pros[0]->id]));
        $this->get('/admin')->assertOk()->assertViewHas('activity', fn ($a) => $a['metrics']['Citas programadas'] === 1);
        $this->get('/admin/reportes?tipo=citas')->assertOk()->assertViewHas('rows', fn ($r) => $r->sum(3) === 1);
        $this->get('/admin/reportes?tipo=citas&profesional='.$pros[1]->id)->assertForbidden();
        $this->get('/admin/reportes/exportar/pdf?tipo=citas')->assertForbidden();
    }

    public function test_filters_and_exports(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Patient::create(['id_type' => 'pasaporte', 'id_number' => 'FICTICIO01', 'first_name' => 'PruebaPrivada', 'last_name' => 'Demo', 'birth_date' => '1990-02-03', 'sex' => 'femenino']);
        $this->get('/admin/reportes')->assertOk()->assertDontSee('PruebaPrivada')->assertSee('Excel');
        $this->get('/admin/reportes?estado=inactive')->assertSee('No hay registros');
        $this->getJson('/admin/reportes?desde=2026-10-31&hasta=2026-01-01')->assertUnprocessable();
        $this->getJson('/admin/reportes?estado=otro')->assertUnprocessable();
        $this->getJson('/admin/reportes?desde=2025-01-01&hasta=2026-01-01')->assertUnprocessable();
        $this->get('/admin/reportes?desde='.today()->toDateString().'&hasta='.today()->toDateString())->assertViewHas('rows', fn ($rows) => $rows->sum(3) === 1);
        $pdf = $this->get('/admin/reportes/exportar/pdf')->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $excel = $this->get('/admin/reportes/exportar/xlsx')->assertOk()->assertDownload();
        $disk = Storage::fake('local');
        $disk->put('report.xlsx', $excel->streamedContent());
        $sheet = IOFactory::load($disk->path('report.xlsx'))->getActiveSheet();
        $this->assertSame('Activo', $sheet->getCell('C4')->getValue());
        $this->assertSame(1, $sheet->getCell('D4')->getValue());
        $this->assertSame(1, $sheet->getCell('D5')->getValue());
        $this->assertDatabaseHas('audit_logs', ['action' => 'report_exported']);
    }
}
