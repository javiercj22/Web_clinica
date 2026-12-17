<?php

namespace Tests\Feature;

use App\Livewire\Admin\EncounterEditor;
use App\Livewire\Admin\EncounterManager;
use App\Livewire\Admin\PatientShow;
use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\DocumentAccessLog;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Models\PatientDocument;
use App\Models\Professional;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ClinicalTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private User $doctor;

    private User $otherDoctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
        [$a, $b] = Professional::take(2)->get();
        $this->doctor = User::factory()->create(['role' => 'medico', 'professional_id' => $a->id]);
        $this->otherDoctor = User::factory()->create(['role' => 'medico', 'professional_id' => $b->id]);
        $this->patient = Patient::create(['id_type' => 'cedula', 'id_number' => PatientsTest::cedula(), 'first_name' => 'Ficticio', 'last_name' => 'Paciente', 'birth_date' => '1985-03-03', 'sex' => 'masculino']);
    }

    private function draft(array $over = [])
    {
        $c = Livewire::test(EncounterEditor::class, ['patientId' => $this->patient->id]);
        foreach ($over + ['justification' => 'Paciente ficticio atendido sin cita previa', 'form.reason' => 'Control de rutina (dato ficticio)', 'form.vitals.systolic' => '120', 'form.vitals.weight' => '70', 'form.vitals.height' => '175'] as $k => $v) {
            $c->set($k, $v);
        }

        return $c;
    }

    public function test_doctor_registers_encounter_encrypted_and_closes_it(): void
    {
        $this->actingAs($this->doctor);
        $this->draft()->call('saveDraft')->assertRedirect();
        $e = MedicalEncounter::sole();
        $this->assertSame('AT-000001', $e->code);
        $this->assertSame('draft', $e->status);
        $this->assertSame(22.9, $e->bmi());
        $raw = DB::table('medical_encounters')->where('id', $e->id)->value('reason');
        $this->assertStringNotContainsString('rutina', $raw, 'el contenido clínico se guarda cifrado');

        $c = Livewire::test(EncounterEditor::class, ['patientId' => $this->patient->id, 'encounterId' => $e->id]);
        $c->call('close')->assertHasErrors(['form.diagnosis', 'form.observations']);
        $c->set('form.observations', 'Examen ficticio sin hallazgos')->set('form.diagnosis', 'Diagnóstico ficticio de prueba')->call('close')->assertHasNoErrors();
        $this->assertTrue($e->fresh()->isClosed());
        $c->set('form.reason', 'Cambio sin motivo')->call('saveDraft')->assertForbidden();
    }

    public function test_vital_signs_are_range_checked(): void
    {
        $this->actingAs($this->doctor);
        $this->draft(['form.vitals.temperature' => '80', 'form.vitals.spo2' => '120'])->call('saveDraft')
            ->assertHasErrors(['form.vitals.temperature', 'form.vitals.spo2']);
    }

    public function test_amendment_keeps_previous_version_with_reason(): void
    {
        $this->actingAs($this->doctor);
        $this->draft(['form.observations' => 'Obs v1', 'form.diagnosis' => 'Dx v1'])->call('close');
        $e = MedicalEncounter::sole();

        $c = Livewire::test(EncounterEditor::class, ['patientId' => $this->patient->id, 'encounterId' => $e->id])->call('startAmend')
            ->set('form.diagnosis', 'Dx v2')->call('amend')->assertHasErrors('amendReason');
        $c->set('amendReason', 'Error de digitación en el diagnóstico')->call('amend')->assertHasNoErrors();

        $e->refresh();
        $this->assertSame(2, $e->version);
        $this->assertSame('Dx v2', $e->diagnosis);
        $this->assertSame('Dx v1', $e->revisions->first()->snapshot['diagnosis']);
        $this->assertTrue(AuditLog::where('action', 'encounter_amended')->exists());
    }

    public function test_clinical_access_requires_care_relationship(): void
    {
        $this->actingAs($this->doctor);
        $this->draft(['form.observations' => 'x', 'form.diagnosis' => 'y'])->call('close');
        $e = MedicalEncounter::sole();

        // Otro médico sin relación asistencial: ni la atención ni el historial.
        $this->actingAs($this->otherDoctor);
        $this->get(route('admin.encounters.show', $e))->assertForbidden();
        $this->assertArrayNotHasKey('clinico', Livewire::test(PatientShow::class, ['patientId' => $this->patient->id])->instance()->tabs($this->patient));
        Livewire::test(PatientShow::class, ['patientId' => $this->patient->id])->call('editBackground')->assertForbidden();

        // Administración y recepción tampoco, aunque gestionen la ficha.
        foreach (['superadmin', 'admin', 'recepcion'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('admin.encounters.show', $e))->assertForbidden();
            $this->assertArrayNotHasKey('clinico', Livewire::test(PatientShow::class, ['patientId' => $this->patient->id])->instance()->tabs($this->patient));
        }

        // Con una cita con ese paciente, el otro médico pasa a tener relación asistencial.
        AppointmentRequest::create(['patient_id' => $this->patient->id, 'professional_id' => $this->otherDoctor->professional_id, 'reference' => 'PG-REL01', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '10:00', 'patient_name' => 'Ficticio Paciente', 'patient_phone' => '0990000000']);
        $this->actingAs($this->otherDoctor);
        $this->get(route('admin.encounters.show', $e))->assertOk()->assertSee($e->code);
        Livewire::test(EncounterEditor::class, ['patientId' => $this->patient->id, 'encounterId' => $e->id])->call('startAmend')->assertForbidden();
    }

    public function test_drafts_are_private_to_their_author(): void
    {
        $this->actingAs($this->doctor);
        $this->draft()->call('saveDraft');
        $e = MedicalEncounter::sole();
        AppointmentRequest::create(['patient_id' => $this->patient->id, 'professional_id' => $this->otherDoctor->professional_id, 'reference' => 'PG-REL02', 'specialty_id' => 1, 'preferred_date' => now()->addDay()->toDateString(), 'preferred_time' => '10:00', 'patient_name' => 'X', 'patient_phone' => '0990000000']);
        $this->actingAs($this->otherDoctor);
        $this->get(route('admin.encounters.show', $e))->assertForbidden();
    }

    public function test_closing_encounter_marks_linked_appointment_attended(): void
    {
        $a = AppointmentRequest::create(['patient_id' => $this->patient->id, 'professional_id' => $this->doctor->professional_id, 'reference' => 'PG-ATT02', 'specialty_id' => 1, 'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'patient_name' => 'X', 'patient_phone' => '0990000000', 'status' => 'confirmed']);
        $this->actingAs($this->doctor);
        Livewire::test(EncounterManager::class)->assertSee('Iniciar atención');
        $c = Livewire::test(EncounterEditor::class, ['patientId' => $this->patient->id, 'appointmentId' => $a->id]);
        foreach (['form.reason' => 'Motivo', 'form.observations' => 'Obs', 'form.diagnosis' => 'Dx'] as $k => $v) {
            $c->set($k, $v);
        }
        $c->call('close');
        $this->assertSame('attended', $a->fresh()->status);
        $this->assertSame($a->id, MedicalEncounter::sole()->appointment_id);
    }

    public function test_clinical_documents_are_private_validated_and_logged(): void
    {
        Storage::fake('local');
        $this->actingAs($this->doctor);
        $this->draft()->call('saveDraft');

        $show = Livewire::test(PatientShow::class, ['patientId' => $this->patient->id])->set('tab', 'clinico');
        // Un archivo con extensión .pdf pero contenido falso se rechaza.
        $show->set('upload', UploadedFile::fake()->createWithContent('falso.pdf', 'no soy un pdf'))->set('doc.title', 'Informe falso')->call('uploadDocument')->assertHasErrors('upload');
        // Un PDF con JavaScript se rechaza.
        $show->set('upload', UploadedFile::fake()->createWithContent('js.pdf', "%PDF-1.4\n1 0 obj << /OpenAction << /S /JavaScript /JS (app.alert(1)) >> >>"))->call('uploadDocument')->assertHasErrors('upload');
        $show->set('upload', UploadedFile::fake()->createWithContent('informe.pdf', "%PDF-1.4\n%ficticio\n%%EOF"))->set('doc.title', 'Informe externo ficticio')->call('uploadDocument')->assertHasNoErrors();

        $d = PatientDocument::sole();
        $this->assertFalse(str_starts_with($d->path, 'public'));
        Storage::disk('local')->assertExists($d->path);
        $this->get(route('admin.documents.patient', [$d, 'descargar']))->assertOk()->assertHeader('Content-Disposition')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(1, DocumentAccessLog::where('document_id', $d->id)->where('action', 'download')->count());

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.documents.patient', [$d, 'ver']))->assertForbidden();
        $this->actingAs($this->otherDoctor);
        $this->get(route('admin.documents.patient', [$d, 'ver']))->assertForbidden();
    }

    public function test_clinical_history_access_is_audited(): void
    {
        $this->actingAs($this->doctor);
        $this->draft()->call('saveDraft');
        AuditLog::query()->delete();
        Livewire::test(PatientShow::class, ['patientId' => $this->patient->id])->set('tab', 'clinico')->assertSee('Antecedentes');
        $this->assertTrue(AuditLog::where('action', 'viewed')->where('patient_id', $this->patient->id)->where('description', 'like', 'Historial clínico%')->exists());
    }

    public function test_starting_encounter_without_relationship_requires_audited_justification(): void
    {
        $this->actingAs($this->doctor);
        $this->draft(['justification' => ''])->call('saveDraft')->assertHasErrors('justification');
        $this->assertSame(0, MedicalEncounter::count());
        $this->draft()->call('saveDraft')->assertHasNoErrors();
        $log = AuditLog::where('action', 'break_glass')->sole();
        $this->assertSame($this->patient->id, $log->patient_id);
        $this->assertStringContainsString('sin cita previa', $log->description);

        // Con una cita asignada no hace falta justificación.
        $p2 = Patient::create(['id_type' => 'pasaporte', 'id_number' => 'X1234567', 'first_name' => 'Otro', 'last_name' => 'Ficticio', 'birth_date' => '1990-01-01', 'sex' => 'femenino']);
        $a = AppointmentRequest::create(['patient_id' => $p2->id, 'professional_id' => $this->doctor->professional_id, 'reference' => 'PG-BG01', 'specialty_id' => 1, 'preferred_date' => now()->toDateString(), 'preferred_time' => '10:00', 'patient_name' => 'X', 'patient_phone' => '0990000000', 'status' => 'confirmed']);
        Livewire::test(EncounterEditor::class, ['patientId' => $p2->id, 'appointmentId' => $a->id])->set('form.reason', 'Motivo')->call('saveDraft')->assertHasNoErrors();
        $this->assertSame(1, AuditLog::where('action', 'break_glass')->count());
    }

    public function test_pdf_active_content_detected_in_escaped_names_and_compressed_streams(): void
    {
        $this->assertTrue(\App\Support\DocumentStore::pdfHasActiveContent("%PDF-1.7\n1 0 obj << /S /Java#53cript >> endobj"));
        $hidden = gzcompress('<< /Type /Action /S /JavaScript /JS (x) >>');
        $this->assertTrue(\App\Support\DocumentStore::pdfHasActiveContent("%PDF-1.7\n2 0 obj << /Type /ObjStm /Filter /FlateDecode >>\nstream\n".$hidden."\nendstream\nendobj"));
        // Bomba de compresión: se rechaza sin agotar la memoria.
        $bomb = gzcompress(str_repeat('A', \App\Support\DocumentStore::INFLATE_LIMIT + 1024), 9);
        $this->assertTrue(\App\Support\DocumentStore::pdfHasActiveContent("%PDF-1.7\n4 0 obj << /Filter /FlateDecode >>\nstream\n".$bomb."\nendstream"));
        // Flujo truncado/corrupto tras el código activo: se analiza lo descomprimido antes del error.
        $truncated = substr(gzcompress('<< /S /JavaScript /JS (x) >>'.bin2hex(random_bytes(20000))), 0, -200).str_repeat("\xFF", 64);
        $this->assertTrue(\App\Support\DocumentStore::pdfHasActiveContent("%PDF-1.7\nstream\n".$truncated."\nendstream"));
        $this->assertFalse(\App\Support\DocumentStore::pdfHasActiveContent("%PDF-1.7\n3 0 obj << /Type /Page /Annots [<< /A << /S /URI /URI (https://ejemplo.test) >> >>] >> endobj"));
    }
}