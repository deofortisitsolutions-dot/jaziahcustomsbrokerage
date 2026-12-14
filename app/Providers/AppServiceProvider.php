<?php

namespace App\Providers;

use App\Services\OperationalOptionService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OperationalOptionService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
