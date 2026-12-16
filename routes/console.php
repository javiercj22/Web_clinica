<?php

use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Artisan;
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
