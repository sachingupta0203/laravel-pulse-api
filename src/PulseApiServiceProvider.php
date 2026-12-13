<?php

namespace Sachin\PulseApi;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Pulse;
use Laravel\Pulse\Recorders\SlowRequests;
use Laravel\Pulse\Recorders\UserRequests;
use Sachin\PulseApi\Http\Middleware\ForceJsonResponse;

class PulseApiServiceProvider extends ServiceProvider
{
    /**
     * Register: only bind things. Other providers may not be ready yet.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pulse-api.php', 'pulse-api');

        $this->app->singleton(CardRunner::class);

        // Pulse decides about its /pulse route in its own boot(). Hooking into
        // the moment the Pulse singleton is created works whatever order the
        // providers are registered in.
        // The config is read inside the callback, when Pulse is created, not now.
        $this->app->afterResolving(Pulse::class, function (Pulse $pulse) {
            if (config('pulse-api.disable_pulse_dashboard')) {
                $pulse->ignoreRoutes();
            }
        });
    }

    /**
     * Boot: every provider is registered, so routes and publishing are safe.
     */
    public function boot(): void
    {
        $this->registerRoutes();
        $this->ignoreOwnRequests();
        $this->registerPublishing();
    }

    /**
     * Recorders read their "ignore" patterns from config every time they
     * record, so appending here works no matter which provider booted first.
     */
    protected function ignoreOwnRequests(): void
    {
        if (! config('pulse-api.enabled') || ! config('pulse-api.ignore_own_requests')) {
            return;
        }

        $pattern = '#^/'.preg_quote(trim(config('pulse-api.prefix'), '/'), '#').'/v1(/|$)#';

        foreach ([SlowRequests::class, UserRequests::class] as $recorder) {
            $key = "pulse.recorders.{$recorder}.ignore";

            if (config()->has("pulse.recorders.{$recorder}")) {
                config([$key => [...(array) config($key, []), $pattern]]);
            }
        }
    }

    protected function registerRoutes(): void
    {
        if (! config('pulse-api.enabled')) {
            return;
        }

        Route::group([
            'domain' => config('pulse-api.domain'),
            'prefix' => trim(config('pulse-api.prefix'), '/').'/v1',
            // ForceJsonResponse runs first so even auth errors come back as JSON.
            'middleware' => [ForceJsonResponse::class, ...(array) config('pulse-api.middleware')],
            'as' => 'pulse-api.',
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        });
    }

    protected function registerPublishing(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([Commands\DemoDataCommand::class]);

            $this->publishes([
                __DIR__.'/../config/pulse-api.php' => config_path('pulse-api.php'),
            ], 'pulse-api-config');
        }
    }
}
