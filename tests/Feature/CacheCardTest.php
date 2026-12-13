<?php

use Laravel\Pulse\Facades\Pulse;

beforeEach(fn () => $this->allowPulse());

it('returns totals, hit rate and per-key counts', function () {
    foreach (range(1, 3) as $i) {
        Pulse::record('cache_hit', 'users:1')->count();
    }
    Pulse::record('cache_miss', 'users:1')->count();
    Pulse::record('cache_miss', 'settings')->count();
    Pulse::ingest();

    $response = $this->getJson('/api/pulse/v1/cache')->assertOk();

    $response
        ->assertJsonPath('data.totals', ['hits' => 3, 'misses' => 2, 'hit_rate' => 60])
        ->assertJsonCount(2, 'data.keys');

    $keys = collect($response->json('data.keys'))->keyBy('key');

    expect($keys['users:1'])->toBe(['key' => 'users:1', 'hits' => 3, 'misses' => 1, 'hit_rate' => 75])
        ->and($keys['settings'])->toBe(['key' => 'settings', 'hits' => 0, 'misses' => 1, 'hit_rate' => 0]);
});

it('reports a null hit rate when there were no cache calls', function () {
    $this->getJson('/api/pulse/v1/cache')
        ->assertJsonPath('data.totals', ['hits' => 0, 'misses' => 0, 'hit_rate' => null])
        ->assertJsonPath('data.keys', []);
});
