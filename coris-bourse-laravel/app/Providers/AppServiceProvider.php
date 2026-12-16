<?php

namespace App\Providers;

use App\Contracts\OrderTransmitter;
use App\Services\Broker\HttpOrderTransmitter;
use App\Services\Broker\NullOrderTransmitter;
use App\Services\Saspay\SaspayClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Services métier partagés. Les autres services (AuditService, OtpService,
     * LedgerService, etc.) sont résolus automatiquement par le conteneur.
     */
    public function register(): void
    {
        $this->app->singleton(SaspayClient::class, fn () => new SaspayClient);

        $this->app->bind(OrderTransmitter::class, fn () => config('coris.broker.enabled', false)
            ? new HttpOrderTransmitter
            : new NullOrderTransmitter);
    }

    public function boot(): void
    {
        // Limiteur nommé utilisé par le groupe de middleware `api` de Laravel.
        // Les routes métier sensibles ont en plus leurs propres limites
        // persistantes (RateLimitService), indépendantes du cache.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
