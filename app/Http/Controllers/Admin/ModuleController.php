<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Promotion;
use App\Models\Specialty;
use App\Models\User;
use App\Interoperability\Contracts\HealthRecordGateway;
use App\Interoperability\Mappers\EncounterMapper;
use App\Support\ClinicalDemo;
use App\Support\DemoData;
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
            'profesionales' => ['professionals' => Professional::with('specialty')->orderBy('sort')->get()],
            'citas' => ['appointments' => DemoData::appointments(), 'specialties' => Specialty::active()->pluck('name')],
            'galeria' => ['images' => GalleryImage::orderBy('sort')->get()],
            'horarios' => ['professionals' => Professional::with('specialty')->orderBy('sort')->get()],
            'pacientes' => ['patients' => ClinicalDemo::patients(), 'timeline' => ClinicalDemo::patientTimeline()],
            'atenciones' => ['encounters' => ClinicalDemo::encounters()],
            'reportes' => ['report' => ClinicalDemo::reports()],
            'pras' => ['pras' => ClinicalDemo::pras(), 'gateway' => app(HealthRecordGateway::class), 'config' => config('interoperability.pras')],
            'arquitectura' => ['draft' => (new EncounterMapper)->toExchangeDraft(ClinicalDemo::encounters()[0])],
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
            'promociones' => [
                'columns' => ['Campaña', 'Especialidad', 'Precio', 'Vigencia', 'Estado'],
                'rows' => Promotion::with('specialty')->get()->map(fn ($p) => [$p->title, $p->specialty?->name, $p->price ? '$'.$p->price : 'Por confirmar', $p->ends_at?->isoFormat('D MMM YYYY') ?? 'Sin fecha', $p->is_active ? 'Publicada' : 'Retirada'])->all(),
            ],
            'blog' => [
                'columns' => ['Título', 'Categoría', 'Lectura', 'Publicado', 'Estado'],
                'rows' => Post::latest('published_at')->get()->map(fn ($p) => [$p->title, $p->category, $p->reading_minutes.' min', $p->published_at?->isoFormat('D MMM YYYY'), 'Publicado'])->all(),
            ],
            'preguntas' => [
                'columns' => ['Pregunta', 'Orden', 'Estado'],
                'rows' => Faq::orderBy('sort')->get()->map(fn ($f) => [$f->question, $f->sort + 1, $f->is_active ? 'Publicada' : 'Oculta'])->all(),
            ],
            'mensajes' => [
                'columns' => ['Remitente', 'Asunto', 'Recibido', 'Estado'],
                'rows' => DemoData::messages(),
                'demo' => true,
            ],
            'usuarios' => [
                'columns' => ['Nombre', 'Correo', 'Rol', 'Estado'],
                'rows' => User::all()->map(fn ($u) => [$u->name, $u->email, 'Administrador', 'Activo'])
                    ->merge([['Usuario de ejemplo', 'recepcion@ejemplo.test', 'Recepción', 'Invitado'], ['Usuario de ejemplo', 'contenido@ejemplo.test', 'Editor de contenido', 'Invitado']])->all(),
            ],
            'roles' => [
                'columns' => ['Rol', 'Descripción', 'Permisos', 'Usuarios'],
                'rows' => [
                    ['Administrador', 'Acceso total al panel y la configuración', 'Todos', '1'],
                    ['Recepción', 'Gestiona solicitudes de cita y mensajes', 'Citas, horarios, mensajes', '0'],
                    ['Editor de contenido', 'Publica campañas, blog y galería', 'Promociones, blog, galería, FAQ', '0'],
                    ['Profesional médico', 'Registra atenciones de sus pacientes (propuesta)', 'Agenda propia, atenciones propias', '0'],
                    ['Responsable de interoperabilidad', 'Supervisa reportes y futuros envíos oficiales (propuesta)', 'Reportes, PRAS (lectura)', '0'],
                    ['Auditor', 'Revisa el registro de actividad, sin acceso a datos clínicos (propuesta)', 'Bitácora (lectura)', '0'],
                ],
                'demo' => true,
            ],
            default => ['columns' => [], 'rows' => []],
        };
    }
}
