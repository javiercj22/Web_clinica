<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Promotion;
use App\Models\Specialty;
use App\Support\DemoData;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            // Conteos reales del contenido cargado
            'content' => [
                'Especialidades' => Specialty::where('is_active', true)->count(),
                'Profesionales' => Professional::where('is_active', true)->count(),
                'Promociones vigentes' => Promotion::current()->count(),
                'Artículos publicados' => Post::published()->count(),
            ],
            // Indicadores de ejemplo (aún no existe medición real)
            'demo' => DemoData::dashboard(),
            'requests' => array_slice(DemoData::appointments(), 0, 6),
        ]);
    }
}
