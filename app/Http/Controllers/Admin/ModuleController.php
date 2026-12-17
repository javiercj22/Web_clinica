<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interoperability\Contracts\HealthRecordGateway;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\ActivityReport;
use App\Support\ClinicalDemo;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __invoke(string $module): View
    {
        $meta = config("admin.modules.$module") + ['key' => $module];

        // Módulos con vista propia
        if (ViewFactory::exists("admin.modules.$module")) {
            return view("admin.modules.$module", ['meta' => $meta] + $this->data($module));
        }

        // Módulos con tabla genérica
        return view('admin.modules.table', ['meta' => $meta] + $this->table($module));
    }

    private function data(string $module): array
    {
        return match ($module) {
            'reportes' => ActivityReport::build(request()),
            'pras' => ['pras' => ClinicalDemo::pras(), 'gateway' => app(HealthRecordGateway::class), 'config' => config('interoperability.pras')],
            'arquitectura' => [],
            'roles' => [
                'roles' => config('admin.roles'),
                'modules' => config('admin.modules'),
                'counts' => User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
                'logs' => AuditLog::with('user:id,name')->latest('id')->take(40)->get(),
            ],
            default => [],
        };
    }

    /** Define columnas y filas para la vista de tabla reutilizable. */
    private function table(string $module): array
    {
        return match ($module) {
            default => ['columns' => [], 'rows' => []],
        };
    }
}
