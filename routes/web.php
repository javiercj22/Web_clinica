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
| Portal privado del paciente (guardia «patient», separado del panel del personal)
*/
Route::prefix('portal')->name('portal.')->group(function () {
    $auth = \App\Http\Controllers\Portal\AuthController::class;
    $portal = \App\Http\Controllers\Portal\PortalController::class;
    $docs = \App\Http\Controllers\Portal\DocumentController::class;

    Route::middleware('guest:patient')->group(function () use ($auth) {
        Route::get('/ingresar', [$auth, 'showLogin'])->name('login');
        Route::post('/ingresar', [$auth, 'login'])->middleware('throttle:10,1')->name('login.store');
        Route::get('/activar/{token}', [$auth, 'showActivation'])->where('token', '[A-Za-z0-9]{64}')->name('activate');
        Route::post('/activar/{token}', [$auth, 'activate'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:10,1')->name('activate.store');
        Route::get('/recuperar', [$auth, 'showForgot'])->name('password.request');
        Route::post('/recuperar', [$auth, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/restablecer/{token}', [$auth, 'showReset'])->name('password.reset');
        Route::post('/restablecer', [$auth, 'reset'])->middleware('throttle:5,1')->name('password.update');
    });

    Route::middleware(['auth:patient', \App\Http\Middleware\EnsurePortalSession::class])->group(function () use ($auth, $portal, $docs) {
        Route::post('/salir', [$auth, 'logout'])->name('logout');
        Route::get('/', [$portal, 'dashboard'])->name('dashboard');
        Route::get('/citas', [$portal, 'appointments'])->name('appointments');
        Route::get('/resultados', [$portal, 'results'])->name('results');
        Route::get('/documentos', [$portal, 'documents'])->name('documents');
        Route::get('/notificaciones', [$portal, 'notifications'])->name('notifications');
        Route::get('/perfil', [$portal, 'profile'])->name('profile');
        Route::put('/perfil/contrasena', [$portal, 'updatePassword'])->middleware('throttle:5,1')->name('password.change');
        Route::post('/perfil/sesiones', [$portal, 'logoutOthers'])->middleware('throttle:5,1')->name('sessions.logout');
        Route::post('/perfil/correo', [$portal, 'requestEmailChange'])->middleware('throttle:3,10')->name('email.change');
        Route::get('/perfil/correo/{account}/{hash}', [$portal, 'verifyEmail'])->middleware('signed')->whereNumber('account')->name('email.verify');
        Route::post('/consultar', [$portal, 'switchSubject'])->name('subject');
        Route::get('/resultados/{item}/{mode}', [$docs, 'result'])->whereNumber('item')->whereIn('mode', ['ver', 'descargar'])->middleware('throttle:30,1')->name('results.file');
        Route::get('/documentos/{document}/{mode}', [$docs, 'document'])->whereNumber('document')->whereIn('mode', ['ver', 'descargar'])->middleware('throttle:30,1')->name('documents.file');
    });
});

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
        Route::get('/reportes/exportar/{format}', \App\Http\Controllers\Admin\ReportExportController::class)
            ->whereIn('format', ['pdf', 'xlsx'])->middleware('throttle:10,1')->name('reports.export');
        Route::get('/{module}', ModuleController::class)
            ->whereIn('module', array_keys(config('admin.modules')))
            ->middleware('can:module,module')
            ->name('module');
    });
});
