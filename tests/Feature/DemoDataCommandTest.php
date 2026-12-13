<?php

use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->allowPulse());

it('fills every card with demo data', function () {
    $this->artisan('pulse-api:demo-data')->assertSuccessful();

    expect(DB::table('pulse_aggregates')->count())->toBeGreaterThan(0);

    foreach (['1h', '7d'] as $period) {
        foreach (['slow-queries', 'slow-requests', 'slow-jobs', 'slow-outgoing-requests', 'exceptions', 'usage', 'queues', 'servers'] as $card) {
            expect($this->getJson("/api/pulse/v1/{$card}?period={$period}")->assertOk()->json('data'))
                ->not->toBeEmpty("{$card} is empty for {$period}");
        }

        expect($this->getJson("/api/pulse/v1/cache?period={$period}")->json('data.totals.hits'))->toBeGreaterThan(0);
    }

    $queue = collect($this->getJson('/api/pulse/v1/queues')->json('data'))->firstWhere('key', 'redis:default');
    expect(collect($queue['graph']['processed'])->filter()->count())->toBeGreaterThan(30);
});

it('can wipe old data first with --fresh', function () {
    DB::table('pulse_values')->insert(['timestamp' => time(), 'type' => 'old', 'key' => 'x', 'key_hash' => md5('x'), 'value' => '1']);

    $this->artisan('pulse-api:demo-data --fresh')->assertSuccessful();

    expect(DB::table('pulse_values')->where('type', 'old')->count())->toBe(0);
});
