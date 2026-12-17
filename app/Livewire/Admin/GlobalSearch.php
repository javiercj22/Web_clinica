<?php

namespace App\Livewire\Admin;

use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Specialty;
use Illuminate\Support\Str;
use Livewire\Component;

/** Buscador del panel: módulos y registros, filtrado por los permisos del usuario. */
class GlobalSearch extends Component
{
    public string $q = '';

    public function results(): array
    {
        $term = trim(Str::limit($this->q, 60, ''));
        if (mb_strlen($term) < 2) {
            return [];
        }
        $user = auth()->user();
        $can = fn (string $m) => $user?->canAccessModule($m);
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
        $url = fn (string $m, array $q = []) => route('admin.module', ['module' => $m] + $q);
        $groups = [];

        $modules = collect(config('admin.modules'))
            ->filter(fn ($meta, $key) => $can($key) && Str::contains(Str::lower(Str::ascii($meta['label'])), Str::lower(Str::ascii($term))))
            ->map(fn ($meta, $key) => ['title' => $meta['label'], 'meta' => 'Módulo', 'icon' => $meta['icon'] ?? 'layout-grid', 'url' => $url($key)])->values()->take(4)->all();
        if ($modules) {
            $groups['Módulos'] = $modules;
        }

        if ($can('citas')) {
            $rows = AppointmentRequest::visibleTo($user)->with('specialty:id,name')
                ->where(fn ($q) => $q->where('reference', 'like', $like)->orWhere('patient_name', 'like', $like))
                ->latest()->take(5)->get()
                ->map(fn ($a) => ['title' => $a->reference.' · '.$a->patient_name, 'meta' => ($a->specialty?->name ?? '').' · '.$a->preferred_date->format('d/m'), 'icon' => 'calendar-check', 'url' => $url('citas', ['q' => $a->reference])])->all();
            if ($rows) {
                $groups['Citas'] = $rows;
            }
        }
        if ($can('mensajes')) {
            $rows = ContactMessage::where(fn ($q) => $q->where('subject', 'like', $like)->orWhere('name', 'like', $like))
                ->latest()->take(4)->get()
                ->map(fn ($m) => ['title' => $m->subject, 'meta' => $m->name, 'icon' => 'mail', 'url' => $url('mensajes', ['q' => $m->subject])])->all();
            if ($rows) {
                $groups['Mensajes'] = $rows;
            }
        }
        foreach ([
            ['especialidades', 'Especialidades', Specialty::class, 'name', 'stethoscope'],
            ['profesionales', 'Profesionales', Professional::class, 'name', 'user-round'],
            ['blog', 'Blog', Post::class, 'title', 'newspaper'],
        ] as [$module, $label, $model, $col, $icon]) {
            if (! $can($module)) {
                continue;
            }
            $rows = $model::where($col, 'like', $like)->take(4)->get()
                ->map(fn ($r) => ['title' => $r->{$col}, 'meta' => $label, 'icon' => $icon, 'url' => $url($module, ['q' => $r->{$col}])])->all();
            if ($rows) {
                $groups[$label] = $rows;
            }
        }

        return $groups;
    }

    public function render()
    {
        return view('livewire.admin.global-search', ['groups' => $this->results()]);
    }
}
