<?php

beforeEach(fn () => $this->allowPulse());

it('accepts every period and its alias', function (string $input, string $expected) {
    $this->getJson("/api/pulse/v1/cache?period={$input}")
        ->assertOk()
        ->assertJsonPath('meta.period', $expected);
})->with([
    ['1_hour', '1_hour'], ['1h', '1_hour'],
    ['6_hours', '6_hours'], ['6h', '6_hours'],
    ['24_hours', '24_hours'], ['24h', '24_hours'],
    ['7_days', '7_days'], ['7d', '7_days'],
]);

it('defaults to one hour', function () {
    $this->getJson('/api/pulse/v1/cache')->assertJsonPath('meta.period', '1_hour');
});

it('rejects other periods on every card', function (string $path) {
    $this->getJson("/api/pulse/v1/{$path}?period=30_days")
        ->assertStatus(422)
        ->assertJsonValidationErrors('period');
})->with(['servers', 'usage', 'queues', 'cache', 'slow-queries', 'exceptions', 'dashboard']);
