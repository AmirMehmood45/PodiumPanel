<?php

namespace App\Providers;

use App\Models\ClientService;
use App\Policies\ClientServicePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(ClientService::class, ClientServicePolicy::class);

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\InvoicePaid::class,
            \App\Listeners\ProvisionHostingAccount::class
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\InvoicePaid::class,
            \App\Listeners\RegisterPaidDomain::class
        );

        // API Rate Limiting (Redis Backed)
        \Illuminate\Support\Facades\RateLimiter::for('api', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Authentication Rate Limiting (Bruteforce Protection)
        \Illuminate\Support\Facades\RateLimiter::for('login', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($request->email . $request->ip());
        });
    }
}
