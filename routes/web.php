<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SpecialtyController;
use Illuminate\Support\Facades\Route;

/*
| Sitio público (sin inicio de sesión)
*/
Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/nosotros', 'about')->name('about');
    Route::get('/equipo-medico', 'team')->name('team');
    Route::get('/promociones', 'promotions')->name('promotions');
    Route::get('/instalaciones', 'facilities')->name('facilities');
    Route::get('/contacto', 'contact')->name('contact');
    Route::get('/agendar-cita', 'appointment')->name('appointment');
    Route::get('/privacidad', 'privacy')->name('privacy');
});

Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('sitemap');

Route::get('/especialidades', [SpecialtyController::class, 'index'])->name('specialties.index');
Route::get('/especialidades/{specialty}', [SpecialtyController::class, 'show'])->name('specialties.show');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');

/*
| Panel administrativo (separado y protegido)
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
        Route::get('/verificacion', [\App\Http\Controllers\Admin\TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
        Route::post('/verificacion', [\App\Http\Controllers\Admin\TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('two-factor.verify');
    });

    Route::middleware(['auth', \App\Http\Middleware\EnsureUserIsActive::class, \App\Http\Middleware\EnsureTwoFactor::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/seguridad/dos-pasos', [\App\Http\Controllers\Admin\TwoFactorController::class, 'setup'])->name('two-factor.setup');
        Route::post('/seguridad/dos-pasos', [\App\Http\Controllers\Admin\TwoFactorController::class, 'enable'])->middleware('throttle:10,1')->name('two-factor.enable');
        Route::delete('/seguridad/dos-pasos', [\App\Http\Controllers\Admin\TwoFactorController::class, 'disable'])->name('two-factor.disable');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/pacientes/{patient}', [\App\Http\Controllers\Admin\PatientController::class, 'show'])
            ->whereNumber('patient')->middleware("can:perm,'pacientes','view'")->name('patients.show');
        Route::get('/atenciones/nueva/{patient}', fn (\App\Models\Patient $patient) => view('admin.encounters.edit', ['patientId' => $patient->id, 'encounterId' => null, 'appointmentId' => request()->integer('cita') ?: null, 'meta' => config('admin.modules.atenciones') + ['key' => 'atenciones']]))
            ->whereNumber('patient')->middleware("can:perm,'atenciones','create'")->name('encounters.create');
        Route::get('/atenciones/{encounter}', fn (\App\Models\MedicalEncounter $encounter) => view('admin.encounters.edit', ['patientId' => $encounter->patient_id, 'encounterId' => $encounter->id, 'appointmentId' => null, 'meta' => config('admin.modules.atenciones') + ['key' => 'atenciones']]))
            ->whereNumber('encounter')->middleware("can:perm,'atenciones','view'")->name('encounters.show');
        Route::get('/laboratorio/ordenes/{order}', fn (\App\Models\LabOrder $order) => view('admin.lab.order', ['orderId' => $order->id, 'code' => $order->code, 'meta' => config('admin.modules.ordenes') + ['key' => 'ordenes']]))
            ->whereNumber('order')->middleware("can:perm,'ordenes','view'")->name('lab.orders.show');
        Route::get('/documentos/laboratorio/{document}/{mode}', \App\Http\Controllers\Admin\LabDocumentController::class)
            ->whereNumber('document')->whereIn('mode', ['ver', 'descargar'])->middleware('throttle:60,1')->name('documents.lab');
        Route::get('/documentos/paciente/{document}/{mode}', [\App\Http\Controllers\Admin\DocumentController::class, 'patientDocument'])
            ->whereNumber('document')->whereIn('mode', ['ver', 'descargar'])->middleware('throttle:60,1')->name('documents.patient');
        Route::get('/{module}', ModuleController::class)
            ->whereIn('module', array_keys(config('admin.modules')))
            ->middleware('can:module,module')
            ->name('module');
    });
});
