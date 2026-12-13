<?php

use Laravel\Pulse\Http\Middleware\Authorize;

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled
    |--------------------------------------------------------------------------
    |
    | Set to false to stop the package from registering any route.
    |
    */

    'enabled' => env('PULSE_API_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Domain and prefix
    |--------------------------------------------------------------------------
    |
    | Every endpoint lives under {domain}/{prefix}/v1, for example
    | /api/pulse/v1/slow-queries.
    |
    */

    'domain' => env('PULSE_API_DOMAIN'),

    'prefix' => env('PULSE_API_PREFIX', 'api/pulse'),

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | Authorize checks Pulse's own "viewPulse" gate, so the same rule decides
    | who can see the dashboard and the API. For a separate frontend with
    | Sanctum tokens, use:
    |
    |   ['api', 'auth:sanctum', 'abilities:pulse:read', Authorize::class]
    |
    */

    'middleware' => [
        'api',
        Authorize::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Each card result is cached for this many seconds in Pulse's cache store
    | (config('pulse.cache')), matching the dashboard's own 5 second cache.
    | Set to 0 to disable caching.
    |
    */

    'cache_seconds' => (int) env('PULSE_API_CACHE_SECONDS', 5),

    /*
    |--------------------------------------------------------------------------
    | Ignore own requests
    |--------------------------------------------------------------------------
    |
    | A frontend polls these endpoints every few seconds. Without this, every
    | poll would be recorded by Pulse's UserRequests and SlowRequests
    | recorders and fill the Usage card with API traffic. When true, the
    | package adds its own path to both recorders' "ignore" lists, the same
    | way Pulse's config ignores the /pulse dashboard.
    |
    */

    'ignore_own_requests' => env('PULSE_API_IGNORE_OWN_REQUESTS', true),

    /*
    |--------------------------------------------------------------------------
    | Disable Pulse's own dashboard
    |--------------------------------------------------------------------------
    |
    | When your frontend replaces the Livewire dashboard, set this to true to
    | stop Pulse registering its /pulse route (calls Pulse::ignoreRoutes()).
    | Required if you remove Livewire from your app (see the README).
    |
    */

    'disable_pulse_dashboard' => env('PULSE_API_DISABLE_DASHBOARD', false),

];
