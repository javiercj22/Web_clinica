<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Panel del personal y portal del paciente tienen accesos separados.
        $middleware->redirectGuestsTo(fn ($request) => $request->is('portal', 'portal/*') ? route('portal.login') : route('admin.login'));
        $middleware->redirectUsersTo(fn ($request) => $request->is('portal', 'portal/*') ? route('portal.dashboard') : route('admin.dashboard'));
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\CountPageView::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
