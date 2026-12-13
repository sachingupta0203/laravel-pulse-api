<?php

use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Recorders\SlowQueries;

beforeEach(fn () => $this->allowPulse());

it('returns every card in one response', function () {
    Pulse::record('cache_hit', 'a')->count();
    Pulse::ingest();

    $response = $this->getJson('/api/pulse/v1/dashboard?period=24h')->assertOk();

    expect(array_keys($response->json('data')))->toBe([
        'servers', 'usage', 'queues', 'cache', 'slow_queries',
        'exceptions', 'slow_requests', 'slow_jobs', 'slow_outgoing_requests',
    ]);

    $response
        ->assertJsonPath('meta.period', '24_hours')
        ->assertJsonPath('data.cache.data.totals.hits', 1)
        ->assertJsonPath('data.cache.meta.period', '24_hours')
        ->assertJsonPath('data.slow_queries.meta.order_by', 'slowest');
});

it('can return only some cards', function () {
    $data = $this->getJson('/api/pulse/v1/dashboard?only=cache,servers')->json('data');

    expect(array_keys($data))->toBe(['servers', 'cache']);
});

it('exposes periods and safe recorder settings', function () {
    config(['pulse.recorders' => [
        SlowQueries::class => [
            'enabled' => true,
            'sample_rate' => 1,
            'threshold' => 1000,
            'location' => true,
            'ignore' => ['/(["`])pulse_[\w]+?\1/'],
        ],
    ]]);

    $this->getJson('/api/pulse/v1/config')
        ->assertOk()
        ->assertJsonPath('data.periods', ['1_hour', '6_hours', '24_hours', '7_days'])
        ->assertJsonPath('data.default_period', '1_hour')
        ->assertJsonPath('data.recorders.0', [
            'recorder' => 'SlowQueries',
            'class' => SlowQueries::class,
            'enabled' => true,
            'sample_rate' => 1,
            'threshold' => 1000,
        ])
        ->assertJsonMissingPath('data.recorders.0.ignore');
});

it('registers named routes under the v1 prefix', function () {
    expect(route('pulse-api.slow-queries', absolute: false))->toBe('/api/pulse/v1/slow-queries')
        ->and(route('pulse-api.dashboard', absolute: false))->toBe('/api/pulse/v1/dashboard');
});

it('only allows GET', function () {
    $this->postJson('/api/pulse/v1/cache')->assertStatus(405);
});

it('uses no closures in routes, so php artisan route:cache works', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/pulse/v1'));

    expect($routes)->toHaveCount(11);

    $routes->each(fn ($route) => expect($route->getAction('uses'))->toBeString());
});

it('rejects unknown card names in only', function () {
    $this->getJson('/api/pulse/v1/dashboard?only=cache,nope')
        ->assertStatus(422)
        ->assertJsonValidationErrors('only');
});

it('includes generated_at and the card list in dashboard meta', function () {
    $this->getJson('/api/pulse/v1/dashboard?only=cache')
        ->assertJsonPath('meta.cards', ['cache'])
        ->assertJsonStructure(['meta' => ['period', 'generated_at', 'cards']]);
});
