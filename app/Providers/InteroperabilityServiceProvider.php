<?php

namespace App\Providers;

use App\Interoperability\Contracts\HealthRecordGateway;
use Illuminate\Support\ServiceProvider;

class InteroperabilityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(HealthRecordGateway::class, fn ($app) => $app->make(config('interoperability.gateway')));
    }
}
