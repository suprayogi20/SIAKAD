<?php

namespace App\Providers;

use App\Services\Feeder\FeederClientHttp;
use App\Services\Feeder\FeederClientInterface;
use App\Services\Feeder\FeederClientMock;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Klien Neo Feeder: 'mock' (simulasi) atau 'http' (Feeder asli)
        $this->app->singleton(FeederClientInterface::class, function () {
            if (config('services.feeder.driver', 'mock') === 'http') {
                return new FeederClientHttp(
                    config('services.feeder.url'),
                    config('services.feeder.username'),
                    config('services.feeder.password'),
                );
            }

            return new FeederClientMock;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        });
    }
}
