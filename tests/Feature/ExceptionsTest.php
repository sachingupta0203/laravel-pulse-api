<?php

use Laravel\Pulse\Facades\Pulse;

beforeEach(fn () => $this->allowPulse());

function recordException(string $class, string $location, int $timestamp): void
{
    Pulse::record('exception', json_encode([$class, $location]), $timestamp)->max()->count();
}

it('lists exceptions ordered by count with the latest time as ISO 8601', function () {
    $this->travelTo('2026-12-11 10:00:00');

    recordException('RuntimeException', 'app/A.php:1', now()->subMinutes(5)->timestamp);
    recordException('LogicException', 'app/B.php:2', now()->subMinutes(10)->timestamp);
    recordException('LogicException', 'app/B.php:2', now()->subMinutes(2)->timestamp);
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/exceptions')
        ->assertOk()
        ->assertJsonPath('data.0', [
            'class' => 'LogicException',
            'location' => 'app/B.php:2',
            'count' => 2,
            'latest_at' => '2026-12-11T09:58:00Z',
        ])
        ->assertJsonPath('data.1.class', 'RuntimeException')
        ->assertJsonPath('meta.order_by', 'count');
});

it('can order by latest', function () {
    recordException('OldException', 'a.php:1', now()->subMinutes(30)->timestamp);
    recordException('OldException', 'a.php:1', now()->subMinutes(30)->timestamp);
    recordException('NewException', 'b.php:1', now()->subMinute()->timestamp);
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/exceptions?order_by=latest')
        ->assertJsonPath('data.0.class', 'NewException');
});

it('rejects an unknown order', function () {
    $this->getJson('/api/pulse/v1/exceptions?order_by=slowest')
        ->assertStatus(422)
        ->assertJsonValidationErrors('order_by');
});
