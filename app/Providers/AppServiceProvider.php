<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Ajustes institucionales editados desde el panel.
        Settings::apply();

        // Acceso a módulos del panel según el rol del usuario.
        Gate::define('module', fn (User $user, string $module) => $user->canAccessModule($module));
        Gate::define('perm', fn (User $user, string $module, string $action = 'view') => $user->hasPermission($module, $action));

        // Las peticiones de Livewire también verifican que la cuenta siga activa.
        Livewire::addPersistentMiddleware([EnsureUserIsActive::class, \App\Http\Middleware\EnsureTwoFactor::class]);
    }
}
