<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\View\View;

class PatientController extends Controller
{
    /** Ficha del paciente. Cada apertura queda registrada (acceso a datos personales de salud). */
    public function show(Patient $patient): View
    {
        AuditLog::record('viewed', $patient, 'Ficha '.$patient->record_number);

        return view('admin.patients.show', [
            'patient' => $patient,
            'meta' => config('admin.modules.pacientes') + ['key' => 'pacientes'],
        ]);
    }
}
