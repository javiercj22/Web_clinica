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
use Illuminate\Support\Facades\Storage;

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
| Copia de seguridad de datos, imágenes y documentos privados.
| Conserva las últimas N copias. En producción, copiar además estos archivos fuera del servidor.
*/
Artisan::command('clinic:backup {--keep=14 : Copias a conservar}', function () {
    $password = config('security.backup_password');
    if ((app()->isProduction() || filled($password)) && strlen((string) $password) < 20) {
        $this->error('Configura CLINIC_BACKUP_PASSWORD con al menos 20 caracteres.');

        return 1;
    }
    if ((int) $this->option('keep') < 1) {
        return 1;
    }
    $private = Storage::disk('local');
    $dir = $private->path('backups');
    File::ensureDirectoryExists($dir);
    $stamp = now()->format('Y-m-d_His_u');
    $driver = config('database.default');
    $conn = config("database.connections.$driver");
    $dump = "$dir/db-$stamp.".($conn['driver'] === 'sqlite' ? 'sqlite' : 'sql');

    try {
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
        $tmp = "$zipPath.part";
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('No se pudo crear el archivo.');
        }
        $add = function ($source, $entry) use ($zip, $password) {
            if (! $zip->addFile($source, $entry) || ($password && ! $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password))) {
                throw new RuntimeException('Error al archivar o cifrar la copia.');
            }
        };
        $add($dump, basename($dump));
        foreach (['uploads' => Storage::disk('public')->path(''), 'private/patients' => $private->path('patients'), 'private/lab-results' => $private->path('lab-results')] as $prefix => $folder) {
            if (! is_dir($folder)) {
                continue;
            }
            foreach (File::allFiles($folder) as $file) {
                if (! $file->isLink()) {
                    $add($file->getPathname(), $prefix.'/'.str_replace('\\', '/', $file->getRelativePathname()));
                }
            }
        }
        if (! $zip->close() || ! rename($tmp, $zipPath)) {
            throw new RuntimeException('No se pudo finalizar la copia.');
        }
    } finally {
        unset($add,$zip);
        if (is_file($dump)) {
            unlink($dump);
        }
        if (isset($tmp) && is_file($tmp)) {
            unlink($tmp);
        }
    }

    $old = collect(glob("$dir/respaldo-*.zip"))->sort()->reverse()->slice((int) $this->option('keep'));
    $old->each(fn ($f) => @unlink($f));

    $this->info('Copia creada: '.basename($zipPath).' ('.number_format(filesize($zipPath) / 1048576, 2).' MB)');
})->purpose('Respalda la base de datos, imágenes y documentos privados');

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
            $slot = $a->reminderSlot();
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
