<?php

use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Recorders\Exceptions as ExceptionsRecorder;
use Laravel\Pulse\Recorders\SlowQueries as SlowQueriesRecorder;
use Laravel\Pulse\Recorders\SlowRequests;
use Laravel\Pulse\Recorders\UserRequests;
use Sachin\PulseApi\Tests\Fixtures\User;

/*
 * These tests use Pulse's REAL recorders instead of hand-written records,
 * proving our key parsing matches what Pulse actually stores. Pulse
 * registers them at boot from config('pulse.recorders').
 */
beforeEach(fn () => $this->allowPulse());

it('reads what the real SlowQueries recorder stores', function () {
    config(['pulse.recorders.'.SlowQueriesRecorder::class => [
        'enabled' => true, 'sample_rate' => 1, 'threshold' => 0, 'location' => true, 'max_query_length' => null, 'ignore' => [],
    ]]);

    DB::select('select 1 as one');
    Pulse::ingest();

    $row = collect($this->getJson('/api/pulse/v1/slow-queries')->assertOk()->json('data'))
        ->firstWhere('sql', 'select 1 as one');

    expect($row)->not->toBeNull()
        ->and($row['count'])->toBe(1)
        ->and($row['threshold_ms'])->toBe(0)
        ->and($row['location'])->toBeString();
});

it('reads what the real Exceptions recorder stores', function () {
    config(['pulse.recorders.'.ExceptionsRecorder::class => [
        'enabled' => true, 'sample_rate' => 1, 'location' => true, 'ignore' => [],
    ]]);

    report(new RuntimeException('boom'));
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/exceptions')
        ->assertOk()
        ->assertJsonPath('data.0.class', 'RuntimeException')
        ->assertJsonPath('data.0.count', 1);
});

it('does not record its own API calls as user requests or slow requests', function () {
    config([
        'pulse.recorders.'.SlowRequests::class.'.threshold' => 0,
        'pulse.recorders.'.UserRequests::class.'.sample_rate' => 1,
    ]);

    $user = User::create(['name' => 'A', 'email' => 'a@example.com']);

    $this->actingAs($user)->getJson('/api/pulse/v1/cache')->assertOk();
    Pulse::ingest();

    expect(DB::table('pulse_entries')->whereIn('type', ['user_request', 'slow_request'])->count())->toBe(0);
});

it('adds its path to the recorders ignore lists', function () {
    $ignore = config('pulse.recorders.'.UserRequests::class.'.ignore');

    expect($ignore)->toContain('#^/api/pulse/v1(/|$)#')
        ->and(collect($ignore)->contains(fn ($p) => preg_match($p, '/api/pulse/v1/slow-queries')))->toBeTrue()
        ->and(collect($ignore)->contains(fn ($p) => preg_match($p, '/api/pulse/v10')))->toBeFalse();
});
