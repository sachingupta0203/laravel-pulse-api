<?php

use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\CardRunner;
use Sachin\PulseApi\Cards\Cache;
use Sachin\PulseApi\Support\Period;

beforeEach(fn () => $this->allowPulse());

it('caches a card for cache_seconds and reports it in meta', function () {
    config(['pulse-api.cache_seconds' => 5]);

    Pulse::record('cache_hit', 'a')->count();
    Pulse::ingest();

    $first = $this->getJson('/api/pulse/v1/cache');
    $first->assertJsonPath('meta.cached', false)->assertJsonPath('data.totals.hits', 1);

    Pulse::record('cache_hit', 'a')->count();
    Pulse::ingest();

    // Still the cached result, with the original generated_at.
    $second = $this->getJson('/api/pulse/v1/cache');
    $second->assertJsonPath('meta.cached', true)->assertJsonPath('data.totals.hits', 1);
    expect($second->json('meta.generated_at'))->toBe($first->json('meta.generated_at'));

    $this->travel(6)->seconds();

    $this->getJson('/api/pulse/v1/cache')
        ->assertJsonPath('meta.cached', false)
        ->assertJsonPath('data.totals.hits', 2);
});

it('caches each option combination separately', function () {
    $this->getJson('/api/pulse/v1/slow-queries?order_by=count')->assertJsonPath('meta.cached', false);
    $this->getJson('/api/pulse/v1/slow-queries?order_by=slowest')->assertJsonPath('meta.cached', false);
    $this->getJson('/api/pulse/v1/slow-queries?order_by=count')->assertJsonPath('meta.cached', true);
    $this->getJson('/api/pulse/v1/slow-queries?order_by=count&period=6h')->assertJsonPath('meta.cached', false);
});

it('can turn caching off', function () {
    config(['pulse-api.cache_seconds' => 0]);

    $this->getJson('/api/pulse/v1/cache')->assertJsonPath('meta.cached', false);
    $this->getJson('/api/pulse/v1/cache')->assertJsonPath('meta.cached', false);
});

it('always includes timing meta', function () {
    $meta = $this->getJson('/api/pulse/v1/cache')->json('meta');

    expect($meta)->toHaveKeys(['card', 'period', 'generated_at', 'query_ms', 'cached'])
        ->and($meta['query_ms'])->toBeNumeric()
        ->and($meta['generated_at'])->toEndWith('Z');
});

it('does not pollute the Cache card with its own cache calls', function () {
    // Pulse's CacheInteractions recorder is on (registered at boot from config),
    // so every cache get/put the API makes would be recorded unless ignored.

    $this->getJson('/api/pulse/v1/slow-queries');
    $this->getJson('/api/pulse/v1/slow-queries');
    Pulse::ingest();

    config(['pulse-api.cache_seconds' => 0]);

    $this->getJson('/api/pulse/v1/cache')
        ->assertJsonPath('data.totals', ['hits' => 0, 'misses' => 0, 'hit_rate' => null]);
});

it('uses a cache key that Pulse ignores', function () {
    $key = app(CardRunner::class)->cacheKey(new Cache, Period::OneHour, []);

    expect($key)->toStartWith('laravel:pulse:api:cache:');
});

it('sends Cache-Control and an ETag, and answers 304 when unchanged', function () {
    $first = $this->getJson('/api/pulse/v1/cache')->assertOk();

    expect($first->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=5');
    $etag = $first->headers->get('ETag');
    expect($etag)->not->toBeEmpty();

    $this->getJson('/api/pulse/v1/cache', ['If-None-Match' => $etag])->assertStatus(304);
    $this->getJson('/api/pulse/v1/cache', ['If-None-Match' => '"something-else"'])->assertOk();
});

it('sends no-store when caching is off', function () {
    config(['pulse-api.cache_seconds' => 0]);

    expect($this->getJson('/api/pulse/v1/cache')->headers->get('Cache-Control'))->toContain('no-store');
});
