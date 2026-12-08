<?php

namespace App\Providers;

use App\Services\Hotspot\Contracts\HotspotGateway;
use App\Services\Hotspot\HotspotManager;
use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(HotspotManager::class);
        $this->app->bind(HotspotGateway::class, fn ($app) => $app->make(HotspotManager::class)->gateway());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');
    }
}
