<?php

use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Recorders\SlowQueries as SlowQueriesRecorder;

beforeEach(fn () => $this->allowPulse());

function recordSlowQuery(string $sql, string $location, int $ms): void
{
    Pulse::record('slow_query', json_encode([$sql, $location], JSON_THROW_ON_ERROR), $ms)->max()->count();
}

it('returns an empty list when nothing was recorded', function () {
    $this->getJson('/api/pulse/v1/slow-queries')
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.card', 'slow_queries')
        ->assertJsonPath('meta.period', '1_hour')
        ->assertJsonPath('meta.has_more', false);
});

it('lists slow queries with their slowest time, count and threshold', function () {
    config(['pulse.recorders.'.SlowQueriesRecorder::class.'.threshold' => 1000]);

    recordSlowQuery('select * from users', 'app/Http/Controllers/A.php:10', 1500);
    recordSlowQuery('select * from users', 'app/Http/Controllers/A.php:10', 2500);
    recordSlowQuery('select * from posts', 'app/Http/Controllers/B.php:20', 1200);
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-queries')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0', [
            'sql' => 'select * from users',
            'location' => 'app/Http/Controllers/A.php:10',
            'slowest_ms' => 2500,
            'count' => 2,
            'threshold_ms' => 1000,
        ])
        ->assertJsonPath('data.1.sql', 'select * from posts')
        ->assertJsonPath('meta.order_by', 'slowest');
});

it('can order by count', function () {
    recordSlowQuery('select 1', 'a.php:1', 5000);
    recordSlowQuery('select 2', 'b.php:1', 1100);
    recordSlowQuery('select 2', 'b.php:1', 1100);
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-queries?order_by=count')
        ->assertJsonPath('data.0.sql', 'select 2')
        ->assertJsonPath('data.0.count', 2)
        ->assertJsonPath('meta.order_by', 'count');
});

it('limits results and reports has_more', function () {
    foreach (range(1, 3) as $i) {
        recordSlowQuery("select {$i}", "a.php:{$i}", 1000 + $i);
    }
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-queries?limit=2')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.limit', 2)
        ->assertJsonPath('meta.has_more', true);

    $this->getJson('/api/pulse/v1/slow-queries?limit=3')
        ->assertJsonPath('meta.has_more', false);
});

it('supports per-pattern thresholds', function () {
    config(['pulse.recorders.'.SlowQueriesRecorder::class.'.threshold' => [
        '#^select \* from reports#' => 3000,
        'default' => 500,
    ]]);

    recordSlowQuery('select * from reports', 'a.php:1', 3500);
    recordSlowQuery('select * from users', 'b.php:1', 900);
    Pulse::ingest();

    $rows = collect($this->getJson('/api/pulse/v1/slow-queries')->json('data'))->keyBy('sql');

    expect($rows['select * from reports']['threshold_ms'])->toBe(3000)
        ->and($rows['select * from users']['threshold_ms'])->toBe(500);
});

it('only counts entries inside the period', function () {
    $this->travelTo(now()->subHours(3));
    recordSlowQuery('old query', 'a.php:1', 2000);
    Pulse::ingest();
    $this->travelBack();

    recordSlowQuery('new query', 'b.php:1', 2000);
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-queries?period=1h')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.sql', 'new query');

    $this->getJson('/api/pulse/v1/slow-queries?period=6_hours')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.period', '6_hours');
});

it('rejects bad options with 422', function (string $query, string $field) {
    $this->get('/api/pulse/v1/slow-queries?'.$query)
        ->assertStatus(422)
        ->assertJsonValidationErrors($field);
})->with([
    ['order_by=fastest', 'order_by'],
    ['limit=0', 'limit'],
    ['limit=101', 'limit'],
    ['limit=abc', 'limit'],
    ['period=2_hours', 'period'],
]);
