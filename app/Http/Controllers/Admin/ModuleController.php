<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Professional;
use App\Models\Specialty;
use App\Models\AuditLog;
use App\Models\User;
use App\Interoperability\Contracts\HealthRecordGateway;
use App\Interoperability\Mappers\EncounterMapper;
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
            'horarios' => ['professionals' => Professional::with('specialty')->orderBy('sort')->get()],
            'pacientes' => ['patients' => ClinicalDemo::patients(), 'timeline' => ClinicalDemo::patientTimeline()],
            'atenciones' => ['encounters' => ClinicalDemo::encounters()],
            'reportes' => ['report' => ClinicalDemo::reports()],
            'pras' => ['pras' => ClinicalDemo::pras(), 'gateway' => app(HealthRecordGateway::class), 'config' => config('interoperability.pras')],
            'arquitectura' => ['draft' => (new EncounterMapper)->toExchangeDraft(ClinicalDemo::encounters()[0])],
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
            'servicios' => [
                'columns' => ['Servicio', 'Especialidad', 'Duración', 'Estado'],
                'rows' => Specialty::active()->take(8)->get()->map(fn ($s) => [$s->name.' · consulta', $s->name, '30 min (ejemplo)', 'Borrador'])->all(),
                'demo' => true,
            ],
            default => ['columns' => [], 'rows' => []],
        };
    }
}
