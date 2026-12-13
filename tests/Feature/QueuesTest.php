<?php

use Laravel\Pulse\Facades\Pulse;

beforeEach(fn () => $this->allowPulse());

it('returns a 60 point graph and totals per connection:queue', function () {
    $this->travelTo('2026-12-11 10:30:30');

    foreach (range(1, 4) as $i) {
        Pulse::record('queued', 'redis:default')->count()->onlyBuckets();
    }
    Pulse::record('processed', 'redis:default')->count()->onlyBuckets();
    Pulse::record('failed', 'redis:default')->count()->onlyBuckets();
    Pulse::record('queued', 'database:emails')->count()->onlyBuckets();
    Pulse::ingest();

    $response = $this->getJson('/api/pulse/v1/queues')->assertOk();
    $queues = collect($response->json('data'))->keyBy('key');

    expect($queues)->toHaveCount(2);

    $redis = $queues['redis:default'];
    expect($redis['connection'])->toBe('redis')
        ->and($redis['queue'])->toBe('default')
        ->and($redis['totals'])->toBe(['queued' => 4, 'processing' => 0, 'processed' => 1, 'released' => 0, 'failed' => 1])
        ->and($redis['graph']['timestamps'])->toHaveCount(60)
        ->and($redis['graph']['queued'])->toHaveCount(60)
        ->and(last($redis['graph']['queued']))->toBe(4)
        ->and($redis['graph']['queued'][0])->toBeNull()
        ->and(last($redis['graph']['timestamps']))->toEndWith('Z');
});

it('returns an empty list with no queue activity', function () {
    $this->getJson('/api/pulse/v1/queues')->assertOk()->assertJsonPath('data', []);
});
