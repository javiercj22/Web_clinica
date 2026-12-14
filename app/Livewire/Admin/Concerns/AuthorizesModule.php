<?php

namespace App\Livewire\Admin\Concerns;

/**
 * Verifica el permiso del módulo en CADA petición del componente (carga inicial y cada acción),
 * no sólo al abrir la ruta: así un rol sin permiso no puede invocar acciones directamente.
 */
trait AuthorizesModule
{
    abstract protected function moduleKey(): string;

    public function bootAuthorizesModule(): void
    {
        abort_unless(auth()->user()?->canAccessModule($this->moduleKey()), 403);
    }
}
