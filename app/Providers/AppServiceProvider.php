<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\CarrierInterface;
use App\Models\Shipment;
use App\Policies\ShipmentPolicy;
use App\Services\ShippoCarrierService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CarrierInterface::class, ShippoCarrierService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(Shipment::class, ShipmentPolicy::class);

        RateLimiter::for('quotes', function (Request $request): Limit {
            return Limit::perMinute((int) config('shipping.rate_limits.quotes_per_minute', 30))
                ->by((string) $request->ip());
        });
    }
}
