<?php

namespace App\Http\Controllers;

use App\Models\Specialty;
use Illuminate\View\View;

class SpecialtyController extends Controller
{
    public function index(): View
    {
        return view('public.specialties.index', [
            'specialties' => Specialty::active()->get(),
            'categories' => Specialty::CATEGORIES,
        ]);
    }

    public function show(Specialty $specialty): View
    {
        abort_unless($specialty->is_active, 404);

        return view('public.specialties.show', [
            'specialty' => $specialty->load(['professionals' => fn ($q) => $q->active()]),
            'related' => Specialty::active()->where('category', $specialty->category)->whereKeyNot($specialty->id)->take(3)->get(),
        ]);
    }
}
