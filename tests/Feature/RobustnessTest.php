<?php

use Illuminate\Support\Facades\Config;
use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Support\Graph;

beforeEach(fn () => $this->allowPulse());

it('does not break a whole card on one malformed key', function () {
    Pulse::record('slow_query', 'raw sql without json', 1500)->max()->count();
    Pulse::record('slow_query', json_encode(['select 1', 'a.php:1']), 1200)->max()->count();
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-queries')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.sql', 'raw sql without json')
        ->assertJsonPath('data.0.location', null);
});

it('returns a null location when Pulse location recording is off', function () {
    Pulse::record('exception', json_encode(['RuntimeException', null]), time())->max()->count();
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/exceptions')
        ->assertJsonPath('data.0.class', 'RuntimeException')
        ->assertJsonPath('data.0.location', null);
});

it('treats graph keys as UTC even when the app timezone is not UTC (Carbon 3)', function () {
    $original = date_default_timezone_get();
    date_default_timezone_set('Asia/Kolkata');

    try {
        $graph = Graph::flatten(collect(['cpu' => collect(['2026-12-11 10:00:00' => 10])]), ['cpu']);
        expect($graph['timestamps'])->toBe(['2026-12-11T10:00:00Z']);
    } finally {
        date_default_timezone_set($original);
    }
});

it('puts graph points at the right UTC minute in a non-UTC app', function () {
    Config::set('app.timezone', 'Asia/Kolkata');
    date_default_timezone_set('Asia/Kolkata');

    try {
        $this->travelTo('2026-12-11 10:30:30');
        Pulse::record('queued', 'redis:default')->count()->onlyBuckets();
        Pulse::ingest();

        $graph = $this->getJson('/api/pulse/v1/queues')->json('data.0.graph');
        $last = array_key_last($graph['timestamps']);

        // The newest bucket must contain "now" in UTC, not be 5h30m off.
        expect(abs(strtotime($graph['timestamps'][$last]) - now()->getTimestamp()))->toBeLessThan(120)
            ->and($graph['queued'][$last])->toBe(1);
    } finally {
        date_default_timezone_set('UTC');
    }
});
