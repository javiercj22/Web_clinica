<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Support\Settings;
use Livewire\Component;

/**
 * Personalización visual — módulo FUNCIONAL: textos de portada, aviso superior, descripción SEO
 * y secciones visibles en el inicio. Colores, tipografía y logotipo son la identidad oficial (no editables aquí).
 */
class PersonalizationManager extends Component
{
    use AuthorizesModule;

    public array $form = [];

    protected function moduleKey(): string
    {
        return 'personalizacion';
    }

    public function mount(): void
    {
        $this->form = [
            'badge' => config('clinic.home.badge'), 'title' => config('clinic.home.title'), 'highlight' => config('clinic.home.highlight'),
            'lead' => config('clinic.home.lead'),
            'show_promotions' => (bool) config('clinic.home.show_promotions'), 'show_blog' => (bool) config('clinic.home.show_blog'),
            'description' => config('clinic.site.description'), 'announcement' => config('clinic.site.announcement') ?? '',
        ];
    }

    protected function rules(): array
    {
        return [
            'form.badge' => ['required', 'string', 'max:60'],
            'form.title' => ['required', 'string', 'max:60'],
            'form.highlight' => ['required', 'string', 'max:40'],
            'form.lead' => ['required', 'string', 'max:220'],
            'form.show_promotions' => ['boolean'],
            'form.show_blog' => ['boolean'],
            'form.description' => ['required', 'string', 'min:50', 'max:160'],
            'form.announcement' => ['nullable', 'string', 'max:140'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.badge' => 'etiqueta', 'form.title' => 'título', 'form.highlight' => 'texto destacado', 'form.lead' => 'subtítulo', 'form.description' => 'descripción', 'form.announcement' => 'aviso'];
    }

    public function save(): void
    {
        $f = $this->validate()['form'];
        Settings::save([
            'home.badge' => trim($f['badge']), 'home.title' => trim($f['title']), 'home.highlight' => trim($f['highlight']), 'home.lead' => trim($f['lead']),
            'home.show_promotions' => (bool) $f['show_promotions'], 'home.show_blog' => (bool) $f['show_blog'],
            'site.description' => trim($f['description']), 'site.announcement' => filled($f['announcement']) ? trim($f['announcement']) : null,
        ]);
        AuditLog::record('updated', null, 'Personalización del sitio');
        $this->dispatch('toast', message: 'Cambios publicados en el sitio.');
    }

    public function render()
    {
        return view('livewire.admin.personalization-manager');
    }
}
