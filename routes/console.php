<?php

use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Support\PatientNotifier;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;

/*
| Minimización de datos (LOPDP): las solicitudes de cita y los mensajes antiguos se anonimizan.
| Se conservan el código, la especialidad, la fecha y el estado para estadísticas, sin datos personales.
*/
Artisan::command('clinic:purge-personal-data {--dry-run : Sólo muestra cuántos registros se anonimizarían}', function () {
    $apptCut = now()->subMonths((int) config('clinic.retention.appointments_months', 24));
    $msgCut = now()->subMonths((int) config('clinic.retention.messages_months', 12));

    $appts = AppointmentRequest::where('created_at', '<', $apptCut)->where('patient_name', '!=', 'Anonimizado');
    $msgs = ContactMessage::where('created_at', '<', $msgCut);

    $this->info("Citas a anonimizar: {$appts->count()} · Mensajes a eliminar: {$msgs->count()}");
    if ($this->option('dry-run')) {
        return;
    }

    $a = $appts->update(['patient_name' => 'Anonimizado', 'patient_phone' => '—', 'patient_email' => null]);
    $m = $msgs->delete();
    if ($a || $m) {
        AuditLog::record('retention', null, "Conservación de datos: {$a} citas anonimizadas, {$m} mensajes eliminados", null);
    }
    $this->info('Listo.');
})->purpose('Anonimiza citas y elimina mensajes que superan el plazo de conservación');

Schedule::command('clinic:purge-personal-data')->dailyAt('03:15');

/*
| Copia de seguridad: base de datos + imágenes subidas en un .zip dentro de storage/app/private/backups.
| Conserva las últimas N copias. En producción, copiar además estos archivos fuera del servidor.
*/
Artisan::command('clinic:backup {--keep=14 : Copias a conservar}', function () {
    $dir = storage_path('app/private/backups');
    File::ensureDirectoryExists($dir);
    $stamp = now()->format('Y-m-d_His');
    $driver = config('database.default');
    $conn = config("database.connections.$driver");
    $dump = "$dir/db-$stamp.".($conn['driver'] === 'sqlite' ? 'sqlite' : 'sql');

    if ($conn['driver'] === 'sqlite') {
        // VACUUM INTO crea una copia coherente aunque la base esté en uso.
        DB::statement('VACUUM INTO '.DB::getPdo()->quote($dump));
    } elseif (in_array($conn['driver'], ['mysql', 'mariadb'], true)) {
        $r = Process::env(['MYSQL_PWD' => (string) $conn['password']])->run([
            'mysqldump', '--single-transaction', '--no-tablespaces', '-h', $conn['host'], '-P', (string) $conn['port'], '-u', $conn['username'], $conn['database'], '--result-file='.$dump,
        ]);
        if (! $r->successful()) {
            $this->error('mysqldump falló: '.trim($r->errorOutput()));

            return 1;
        }
    } else {
        $this->error("Motor {$conn['driver']} no soportado por este comando: usa las copias del proveedor.");

        return 1;
    }

    $zip = new ZipArchive;
    $zipPath = "$dir/respaldo-$stamp.zip";
    $zip->open($zipPath, ZipArchive::CREATE);
    $zip->addFile($dump, basename($dump));
    $uploads = storage_path('app/public');
    foreach (File::allFiles($uploads) as $file) {
        $zip->addFile($file->getPathname(), 'uploads/'.str_replace('\\', '/', $file->getRelativePathname()));
    }
    $zip->close();
    @unlink($dump);

    $old = collect(glob("$dir/respaldo-*.zip"))->sort()->reverse()->slice((int) $this->option('keep'));
    $old->each(fn ($f) => @unlink($f));

    $this->info('Copia creada: '.basename($zipPath).' ('.number_format(filesize($zipPath) / 1048576, 2).' MB)');
})->purpose('Crea una copia de seguridad de la base de datos y las imágenes subidas');

Schedule::command('clinic:backup')->dailyAt('02:30');

Artisan::command('clinic:reminders', function () {
    $tomorrow = today()->addDay()->toDateString();
    $count = 0;
    $eligible = AppointmentRequest::where('preferred_date', '>=', $tomorrow)
        ->where('preferred_date', '<', today()->addDays(2)->toDateString())
        ->whereIn('status', ['confirmed', 'rescheduled'])->whereNotNull('patient_id');
    foreach ((clone $eligible)->select('id')->lazyById() as $row) {
        $count += DB::transaction(function () use ($eligible, $row) {
            $a = (clone $eligible)->lockForUpdate()->find($row->id);
            if (! $a) {
                return 0;
            }
            $slot = $a->patient_id.'-'.$a->preferred_date->toDateString().'-'.$a->preferred_time;
            if ($a->reminded_slot === $slot || ! PatientNotifier::appointmentReminder($a)) {
                return 0;
            }
            $a->forceFill(['reminded_slot' => $slot])->save();
            AuditLog::record('appointment:reminder', $a, 'Recordatorio encolado');

            return 1;
        });
    }
    $this->info("Recordatorios encolados: {$count}");
})->purpose('Avisa a las cuentas activas de las citas de mañana');

Schedule::command('clinic:reminders')->hourly()->between('08:00', '19:00')->withoutOverlapping(30);
