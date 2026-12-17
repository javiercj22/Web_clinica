<?php

namespace Database\Seeders;

use App\Models\AppointmentRequest;
use App\Models\LabExam;
use App\Models\LabOrder;
use App\Models\MedicalEncounter;
use App\Models\Patient;
use App\Models\Professional;
use App\Models\User;
use App\Support\LabWorkflow;
use Dompdf\Dompdf;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Datos 100 % FICTICIOS para demostrar los módulos clínicos, de laboratorio y el portal.
 * No contiene información real ni valores clínicos: los informes PDF dicen expresamente
 * «documento de demostración sin valor clínico». Nunca se ejecuta en producción.
 *
 *   php artisan db:seed --class=DemoClinicalSeeder
 *
 * Cuentas del personal de demostración: sólo pueden iniciar sesión si se define DEMO_STAFF_PASSWORD en .env;
 * si no, se crean con una contraseña aleatoria que nadie conoce (sirven como autores de los registros).
 */
class DemoClinicalSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Los datos de demostración no se cargan en producción.');
        }
        if (Patient::where('admin_notes', 'like', '[DEMO]%')->exists()) {
            $this->command?->info('Los datos clínicos de demostración ya existen; no se duplican.');

            return;
        }
        $this->call(DemoContentSeeder::class);

        $staff = $this->staff();
        $exams = $this->catalog();
        $patients = $this->patients($staff['recepcion']);
        $this->appointmentsAndEncounters($patients, $staff);
        $this->laboratory($patients, $exams, $staff);
        $this->portal($patients[0]);
        $this->todayAppointment($patients[2], $staff['medico']);

        $this->command?->info('Datos clínicos ficticios cargados: '.count($patients).' pacientes, atenciones, órdenes y resultados de demostración.');
    }

    /** @return array<string, User> */
    private function staff(): array
    {
        $password = env('DEMO_STAFF_PASSWORD') ?: Str::random(40);
        $pro = Professional::where('is_active', true)->whereNotNull('specialty_id')->orderBy('sort')->first();
        $make = fn (string $role, string $name, array $extra = []) => User::updateOrCreate(
            ['email' => "demo.$role@centromedicopg.test"],
            ['name' => $name, 'password' => Hash::make($password), 'role' => $role, 'is_active' => true] + $extra
        );

        return [
            'medico' => $make('medico', 'Dr. Andrés Demo Salazar', ['professional_id' => $pro->id]),
            'laboratorio' => $make('laboratorio', 'Laboratorio de demostración'),
            'validador' => $make('validador', 'Validación de demostración'),
            'recepcion' => $make('recepcion', 'Recepción de demostración'),
        ];
    }

    /** Catálogo de ejemplo: nombres de exámenes habituales, sin precios ni valores de referencia. */
    private function catalog()
    {
        $items = [
            ['HEM-001', 'Biometría hemática', 'hematologia', 'sangre_total', 24, null],
            ['HEM-002', 'Velocidad de sedimentación', 'hematologia', 'sangre_total', 24, null],
            ['BIO-001', 'Glucosa en ayunas', 'bioquimica', 'suero', 8, 'Ayuno de 8 horas.'],
            ['BIO-002', 'Perfil lipídico', 'bioquimica', 'suero', 24, 'Ayuno de 12 horas.'],
            ['BIO-003', 'Creatinina', 'bioquimica', 'suero', 24, null],
            ['URI-001', 'Examen general de orina', 'uroanalisis', 'orina', 12, 'Primera orina de la mañana en frasco estéril.'],
            ['COP-001', 'Coproparasitario', 'coprologia', 'heces', 24, 'Muestra en frasco estéril.'],
            ['HOR-001', 'TSH', 'hormonas', 'suero', 48, null],
        ];
        foreach ($items as [$code, $name, $cat, $sample, $hours, $prep]) {
            LabExam::updateOrCreate(['code' => $code], ['name' => $name, 'category' => $cat, 'sample_type' => $sample, 'turnaround_hours' => $hours, 'preparation' => $prep, 'is_active' => true,
                'description' => 'Examen de ejemplo del catálogo de demostración.']);
        }

        return collect(LabExam::whereIn('code', array_column($items, 0))->get()->keyBy('code')->all());
    }

    /** Pacientes ficticios con cédulas de formato válido generadas al azar (no corresponden a personas). */
    private function patients(User $recepcion): array
    {
        $people = [
            ['Ana Lucía', 'Demo Andrade', '1990-04-12', 'femenino'], ['Carlos', 'Demo Benítez', '1978-09-30', 'masculino'],
            ['María José', 'Demo Cevallos', '2001-01-18', 'femenino'], ['Luis Alberto', 'Demo Durán', '1965-06-05', 'masculino'],
            ['Valentina', 'Demo Espinoza', '2015-11-22', 'femenino'], ['Jorge', 'Demo Flores', '1984-03-14', 'masculino'],
            ['Gabriela', 'Demo García', '1996-08-09', 'femenino'], ['Pedro', 'Demo Herrera', '1958-12-01', 'masculino'],
        ];
        $list = [];
        foreach ($people as $i => [$first, $last, $birth, $sex]) {
            $list[] = Patient::create([
                'id_type' => 'cedula', 'id_number' => $this->fakeCedula(), 'first_name' => $first, 'last_name' => $last, 'birth_date' => $birth, 'sex' => $sex,
                'email' => 'paciente'.($i + 1).'@ejemplo.test', 'phone' => '09900000'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), 'city' => 'Ciudad de ejemplo',
                'identity_verified_at' => now(), 'identity_verified_by' => $recepcion->id, 'created_by' => $recepcion->id,
                'admin_notes' => '[DEMO] Paciente ficticio para demostraciones.',
                'medical_background' => $i % 3 === 0 ? ['allergies' => 'Dato ficticio de demostración.'] : null,
            ]);
        }

        return $list;
    }

    private function fakeCedula(): string
    {
        do {
            $nine = str_pad((string) random_int(1, 24), 2, '0', STR_PAD_LEFT).random_int(0, 5).str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $sum = 0;
            foreach ([2, 1, 2, 1, 2, 1, 2, 1, 2] as $k => $c) {
                $p = (int) $nine[$k] * $c;
                $sum += $p > 9 ? $p - 9 : $p;
            }
            $id = $nine.((10 - $sum % 10) % 10);
        } while (Patient::where('id_number', $id)->exists());

        return $id;
    }

    private function appointmentsAndEncounters(array $patients, array $staff): void
    {
        $doctor = $staff['medico'];
        $pro = $doctor->professional;
        $statuses = ['attended', 'attended', 'confirmed', 'pending', 'cancelled', 'attended', 'rescheduled', 'no_show'];
        foreach ($patients as $i => $p) {
            $past = $statuses[$i] === 'attended' || $statuses[$i] === 'no_show';
            $date = $past ? now()->subDays(5 + $i * 9) : now()->addDays(2 + $i);
            $a = AppointmentRequest::create([
                'patient_id' => $p->id, 'reference' => 'PG-DEMO'.($i + 1), 'specialty_id' => $pro->specialty_id, 'professional_id' => $pro->id,
                'preferred_date' => $date->toDateString(), 'preferred_time' => sprintf('%02d:00', 8 + $i % 4), 'patient_name' => $p->fullName(),
                'patient_phone' => $p->phone, 'patient_email' => $p->email, 'consent_at' => now(), 'status' => $statuses[$i],
            ]);
            $a->history()->create(['to_status' => 'pending', 'detail' => 'Solicitud de demostración']);

            if ($statuses[$i] === 'attended') {
                MedicalEncounter::create([
                    'patient_id' => $p->id, 'professional_id' => $pro->id, 'specialty_id' => $pro->specialty_id, 'appointment_id' => $a->id, 'author_id' => $doctor->id,
                    'attended_at' => $date->setTime(9, 0), 'status' => 'closed', 'closed_at' => $date->setTime(9, 30), 'closed_by' => $doctor->id,
                    'reason' => '[DEMO] Motivo de consulta ficticio.', 'observations' => '[DEMO] Registro ficticio sin valor clínico.',
                    'diagnosis' => '[DEMO] Texto de ejemplo; no es un diagnóstico real.', 'treatment' => '[DEMO] Texto de ejemplo.',
                    'indications' => '[DEMO] Indicaciones ficticias.', 'vitals' => ['weight' => 70, 'height' => 170],
                    'follow_up_date' => now()->addMonth()->toDateString(),
                ]);
            }
        }
    }

    /** Cita confirmada para hoy: permite mostrar en vivo «Iniciar atención» desde la agenda del médico. */
    private function todayAppointment(Patient $p, User $doctor): void
    {
        $a = AppointmentRequest::create([
            'patient_id' => $p->id, 'reference' => 'PG-DEMOHOY', 'specialty_id' => $doctor->professional->specialty_id, 'professional_id' => $doctor->professional_id,
            'preferred_date' => now()->toDateString(), 'preferred_time' => '16:00', 'patient_name' => $p->fullName(),
            'patient_phone' => $p->phone, 'patient_email' => $p->email, 'consent_at' => now(), 'status' => 'confirmed',
        ]);
        $a->history()->create(['to_status' => 'confirmed', 'detail' => 'Cita de demostración para hoy']);
    }

    private function laboratory(array $patients, $exams, array $staff): void
    {
        $lab = $staff['laboratorio'];
        $val = $staff['validador'];
        $pdf = $this->demoPdf();
        // Distintas etapas del flujo para ver cada estado en el panel y en el portal.
        $plans = [
            [$patients[0], ['HEM-001', 'BIO-001'], 'published'],
            [$patients[1], ['BIO-002'], 'validated'],
            [$patients[2], ['URI-001', 'HEM-001'], 'pending_validation'],
            [$patients[3], ['BIO-003', 'HOR-001'], 'processing'],
            [$patients[4], ['COP-001'], 'sample_received'],
            [$patients[5], ['HEM-002'], 'registered'],
            [$patients[6], ['BIO-001'], 'published'],
        ];
        foreach ($plans as $n => [$patient, $codes, $target]) {
            $order = LabWorkflow::createOrder($staff['recepcion'], $patient, $exams->only($codes)->pluck('id')->all(), $staff['medico']->professional_id, null, $n === 2 ? 'urgent' : 'normal', null);
            if ($target === 'registered') {
                continue;
            }
            LabWorkflow::receiveSample($lab, $order, $order->items->pluck('id')->all(), $exams[$codes[0]]->sample_type);
            foreach ($order->items()->get() as $item) {
                if ($target === 'sample_received') {
                    continue;
                }
                LabWorkflow::startProcessing($lab, $item->fresh());
                if ($target === 'processing') {
                    continue;
                }
                LabWorkflow::uploadResult($lab, $item->fresh(), UploadedFile::fake()->createWithContent('informe-demo.pdf', $pdf), now()->toDateString());
                if ($target === 'pending_validation') {
                    continue;
                }
                LabWorkflow::validate($val, $item->fresh());
                if ($target === 'published') {
                    LabWorkflow::publish($val, $item->fresh());
                }
            }
        }
    }

    /** Cuenta del portal ya activada para la paciente ficticia 1 (usa la misma contraseña de demostración). */
    private function portal(Patient $patient): void
    {
        \App\Models\PatientAccount::updateOrCreate(['patient_id' => $patient->id], [
            'email' => $patient->email, 'password' => env('DEMO_STAFF_PASSWORD') ?: Str::random(40),
            'activated_at' => now(), 'email_verified_at' => now(), 'is_active' => true,
        ]);
    }

    /** PDF de ejemplo que declara no tener valor clínico. */
    private function demoPdf(): string
    {
        $dompdf = new Dompdf;
        $dompdf->loadHtml('<div style="font-family:sans-serif;padding:40px"><h1 style="color:#007C91">Informe de laboratorio de demostración</h1>'
            .'<p><strong>Documento ficticio sin valor clínico.</strong></p><p>Generado automáticamente para mostrar la carga, validación, publicación y descarga de informes. '
            .'No contiene resultados, valores ni interpretaciones médicas.</p><p>'.e(config('clinic.name')).'</p></div>', 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }
}
