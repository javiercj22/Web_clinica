<?php

namespace Tests\Feature;

use App\Livewire\Admin\LabExamManager;
use App\Livewire\Admin\LabOrderManager;
use App\Livewire\Admin\LabOrderShow;
use App\Models\AppointmentRequest;
use App\Models\DocumentAccessLog;
use App\Models\LabExam;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\Patient;
use App\Models\Professional;
use App\Models\User;
use App\Support\ClinicalAccess;
use App\Support\LabWorkflow;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LaboratoryTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private LabExam $hemo;

    private LabExam $glucose;

    private User $lab;

    private User $validator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DemoContentSeeder::class);
        $this->patient = Patient::create(['id_type' => 'cedula', 'id_number' => PatientsTest::cedula(), 'first_name' => 'Lab', 'last_name' => 'Ficticio', 'birth_date' => '1990-01-01', 'sex' => 'femenino']);
        $this->hemo = LabExam::create(['code' => 'HEM-001', 'name' => 'Biometría hemática (demo)', 'category' => 'hematologia', 'sample_type' => 'sangre_total', 'turnaround_hours' => 24]);
        $this->glucose = LabExam::create(['code' => 'BIO-001', 'name' => 'Glucosa (demo)', 'category' => 'bioquimica', 'sample_type' => 'suero', 'turnaround_hours' => 8, 'preparation' => 'Ayuno de 8 horas']);
        $this->lab = User::factory()->create(['role' => 'laboratorio']);
        $this->validator = User::factory()->create(['role' => 'validador']);
    }

    private function pdf(string $name = 'informe.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n% informe ficticio\n%%EOF");
    }

    private function order(?User $by = null): LabOrder
    {
        return LabWorkflow::createOrder($by ?? User::factory()->create(['role' => 'recepcion']), $this->patient, [$this->hemo->id, $this->glucose->id], null, null, 'normal', 'Observación ficticia');
    }

    /** Lleva un examen hasta «Pendiente de validación». */
    private function toValidation(LabOrderItem $item): void
    {
        LabWorkflow::receiveSample($this->lab, $item->order, [$item->id], 'sangre_total');
        LabWorkflow::startProcessing($this->lab, $item->fresh());
        LabWorkflow::uploadResult($this->lab, $item->fresh(), $this->pdf(), now()->toDateString());
    }

    public function test_order_gets_unique_code_due_dates_and_encrypted_notes(): void
    {
        $o = $this->order();
        $this->assertMatchesRegularExpression('/^LAB-\d{4}-\d{5}$/', $o->code);
        $this->assertCount(2, $o->items);
        $this->assertEqualsWithDelta(24 * 60, $o->requested_at->diffInMinutes($o->due_at), 1);
        $this->assertStringNotContainsString('ficticia', (string) \DB::table('lab_orders')->value('notes'));
        $this->assertSame('registered', $o->status);
        $urgent = LabWorkflow::createOrder($this->lab, $this->patient, [$this->hemo->id], null, null, 'urgent', null);
        $this->assertEqualsWithDelta(12 * 60, $urgent->requested_at->diffInMinutes($urgent->due_at), 1);
    }

    public function test_reports_distinguish_pending_and_published_items(): void
    {
        $item = $this->order()->items->firstWhere('lab_exam_id', $this->hemo->id);
        $this->toValidation($item);
        $this->actingAs($this->validator);
        $this->get('/admin/reportes?tipo=pendientes')->assertOk()->assertViewHas('rows', fn ($rows) => $rows->sum(3) === 2);
        $this->get('/admin/reportes?tipo=publicados')->assertOk()->assertSee('No hay registros');
        LabWorkflow::validate($this->validator, $item->fresh());
        LabWorkflow::publish($this->validator, $item->fresh());
        $this->get('/admin/reportes?tipo=publicados')->assertOk()->assertSee($this->hemo->name)->assertDontSee($this->glucose->name);
        $this->get('/admin/reportes?tipo=pendientes')->assertOk()->assertDontSee($this->hemo->name)->assertSee($this->glucose->name);
        $this->get('/admin')->assertViewHas('activity', fn ($a) => $a['metrics']['Resultados disponibles'] === 1);
    }

    public function test_full_workflow_with_four_eyes_validation_and_publication(): void
    {
        $item = $this->order()->items->firstWhere('lab_exam_id', $this->hemo->id);
        $this->toValidation($item);
        $item->refresh();
        $this->assertSame('pending_validation', $item->status);
        $this->assertSame('in_progress', $item->order->fresh()->status);

        // No se publica sin validación.
        $this->assertThrows(fn () => LabWorkflow::publish($this->validator, $item->fresh()), HttpException::class);
        // El laboratorio no puede validar.
        $this->assertThrows(fn () => LabWorkflow::validate($this->lab, $item->fresh()), HttpException::class);
        // Quien cargó el informe no puede validarlo aunque tuviera el permiso.
        $hybrid = User::factory()->create(['role' => 'validador']);
        LabWorkflow::uploadResult($this->lab, $item->fresh(), $this->pdf(), now()->toDateString()); // v2 por el laboratorio
        $item->currentDocument()->first()->update(['uploaded_by' => $hybrid->id]);
        $this->assertThrows(fn () => LabWorkflow::validate($hybrid, $item->fresh()), ValidationException::class);

        LabWorkflow::validate($this->validator, $item->fresh());
        LabWorkflow::publish($this->validator, $item->fresh());
        $item->refresh();
        $this->assertSame('published', $item->status);
        $this->assertSame($this->validator->id, $item->validated_by);
        $this->assertSame(['published', 'validated', 'pending_validation', 'pending_validation', 'processing', 'sample_received', 'registered'], $item->history()->pluck('to_status')->all());
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $item = $this->order()->items->first();
        $this->assertThrows(fn () => LabWorkflow::startProcessing($this->lab, $item), HttpException::class);
        $this->assertThrows(fn () => LabWorkflow::uploadResult($this->lab, $item, $this->pdf(), now()->toDateString()), ValidationException::class);
        LabWorkflow::cancel($this->lab, $item, 'Solicitado por error');
        $this->assertThrows(fn () => LabWorkflow::receiveSample($this->lab, $item->order, [$item->id], 'suero'), ValidationException::class);
        $this->assertThrows(fn () => LabWorkflow::cancel($this->lab, $item->fresh(), 'x'), ValidationException::class);
    }

    public function test_correction_creates_new_version_and_requires_revalidation(): void
    {
        $item = $this->order()->items->first();
        $this->toValidation($item);
        LabWorkflow::validate($this->validator, $item->fresh());
        LabWorkflow::publish($this->validator, $item->fresh());

        $this->assertThrows(fn () => LabWorkflow::uploadResult($this->lab, $item->fresh(), $this->pdf(), now()->toDateString()), ValidationException::class);
        LabWorkflow::uploadResult($this->lab, $item->fresh(), $this->pdf('v2.pdf'), now()->toDateString(), 'Corrección de transcripción');
        $item->refresh();
        $this->assertSame('pending_validation', $item->status);
        $this->assertNull($item->published_at);
        $this->assertSame([2 => 'active', 1 => 'superseded'], $item->documents()->pluck('status', 'version')->all());
    }

    public function test_revocation_and_sample_rejection(): void
    {
        [$a, $b] = $this->order()->items->all();
        $this->toValidation($a);
        LabWorkflow::validate($this->validator, $a->fresh());
        LabWorkflow::publish($this->validator, $a->fresh());
        LabWorkflow::revoke($this->validator, $a->fresh(), 'Muestra hemolizada detectada tras publicar');
        $this->assertSame('processing', $a->fresh()->status);
        $this->assertSame('revoked', $a->documents()->first()->status);
        $this->assertNull($a->fresh()->currentDocument);

        $sample = LabWorkflow::receiveSample($this->lab, $b->order, [$b->id], 'suero');
        LabWorkflow::rejectSample($this->lab, $sample, 'Volumen insuficiente');
        $this->assertSame('registered', $b->fresh()->status);
        $this->assertSame('rejected', $sample->fresh()->status);
    }

    public function test_result_documents_access_by_role_and_logging(): void
    {
        $item = $this->order()->items->first();
        $this->toValidation($item);
        $doc = $item->fresh()->currentDocument;

        $this->actingAs($this->validator)->get(route('admin.documents.lab', [$doc, 'descargar']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, DocumentAccessLog::where('document_type', 'LabResultDocument')->where('action', 'download')->count());

        foreach (['admin', 'superadmin', 'recepcion'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('admin.documents.lab', [$doc, 'ver']))->assertForbidden();
        }
        // Médico sin relación: ni siquiera ve la orden.
        $doctor = User::factory()->create(['role' => 'medico', 'professional_id' => Professional::first()->id]);
        $this->actingAs($doctor)->get(route('admin.documents.lab', [$doc, 'ver']))->assertNotFound();
        $this->get(route('admin.lab.orders.show', $item->order))->assertNotFound();
        // Con una cita con el paciente, sí.
        AppointmentRequest::create(['patient_id' => $this->patient->id, 'professional_id' => $doctor->professional_id, 'reference' => 'PG-LAB01', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'X', 'patient_phone' => '0990000000']);
        $this->get(route('admin.documents.lab', [$doc, 'ver']))->assertOk();
    }

    public function test_doctor_orders_only_for_patients_in_care_and_in_own_name(): void
    {
        [$mine, $other] = Professional::take(2)->get();
        $doctor = User::factory()->create(['role' => 'medico', 'professional_id' => $mine->id]);
        $this->assertThrows(fn () => LabWorkflow::createOrder($doctor, $this->patient, [$this->hemo->id], $other->id, null, 'normal', null), HttpException::class);

        AppointmentRequest::create(['patient_id' => $this->patient->id, 'professional_id' => $mine->id, 'reference' => 'PG-LAB02', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '09:00', 'patient_name' => 'X', 'patient_phone' => '0990000000']);
        $o = LabWorkflow::createOrder($doctor, $this->patient, [$this->hemo->id], $other->id, null, 'normal', null);
        $this->assertSame($mine->id, $o->requested_by_professional_id, 'el médico sólo solicita a su nombre');
    }

    public function test_livewire_screens_and_permissions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recepcion']));
        Livewire::test(LabOrderManager::class)->call('openForm', $this->patient->id)->set('exams', [$this->hemo->id])->call('save')->assertRedirect();
        $o = LabOrder::sole();
        Livewire::test(LabOrderShow::class, ['orderId' => $o->id])->assertSee($this->hemo->name)->assertDontSee('Cargar informe PDF')
            ->call('startProcessing', $o->items->first()->id)->assertForbidden();
        Livewire::test(LabExamManager::class)->assertOk()->call('create')->assertForbidden(); // consulta el catálogo, no lo edita

        $this->actingAs($this->lab);
        Livewire::test(LabOrderShow::class, ['orderId' => $o->id])->set('sampleItems', [$o->items->first()->id])->set('sampleType', 'sangre_total')->call('receiveSample')->assertHasNoErrors()
            ->call('startProcessing', $o->items->first()->id)
            ->call('openUpload', $o->items->first()->id)->set('file', UploadedFile::fake()->createWithContent('x.pdf', 'no es pdf'))->call('upload')->assertHasErrors('file')
            ->set('file', $this->pdf())->call('upload')->assertHasNoErrors();
        $this->assertSame('pending_validation', $o->items->first()->fresh()->status);

        Livewire::test(LabExamManager::class)->call('create')->set('form.code', 'uri-001')->set('form.name', 'Uroanálisis demo')->call('save')->assertHasErrors('form.code')
            ->set('form.code', 'URI-001')->set('form.category', 'uroanalisis')->set('form.sample_type', 'orina')->call('save')->assertHasNoErrors();
        $this->assertTrue(LabExam::where('code', 'URI-001')->exists());
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get('/admin/ordenes')->assertForbidden();
        $this->get(route('admin.lab.orders.show', $o))->assertForbidden();
    }

    public function test_validation_is_bound_to_the_reviewed_version(): void
    {
        $item = $this->order()->items->first();
        $this->toValidation($item);
        $reviewed = $item->fresh()->currentDocument->id;
        LabWorkflow::uploadResult($this->lab, $item->fresh(), $this->pdf('nuevo.pdf'), now()->toDateString()); // llega otra versión
        $this->assertThrows(fn () => LabWorkflow::validate($this->validator, $item->fresh(), $reviewed), ValidationException::class);
        LabWorkflow::validate($this->validator, $item->fresh(), $item->fresh()->currentDocument->id);
        $this->assertSame('validated', $item->fresh()->status);
    }

    public function test_orders_registered_by_staff_do_not_create_care_relationship(): void
    {
        $pro = Professional::first();
        $doctor = User::factory()->create(['role' => 'medico', 'professional_id' => $pro->id]);
        LabWorkflow::createOrder(User::factory()->create(['role' => 'recepcion']), $this->patient, [$this->hemo->id], $pro->id, null, 'normal', null);
        $this->assertFalse(ClinicalAccess::hasCareRelationship($doctor, $this->patient));
    }
}
