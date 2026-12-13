<?php

use Laravel\Pulse\Facades\Pulse;

beforeEach(fn () => $this->allowPulse());

function reportServer(string $slug, string $name, int $cpu, int $memoryUsed): void
{
    Pulse::set('system', $slug, json_encode([
        'name' => $name,
        'cpu' => $cpu,
        'memory_used' => $memoryUsed,
        'memory_total' => 8000,
        'storage' => [['directory' => '/', 'total' => 100000, 'used' => 40000]],
    ]));
    Pulse::record('cpu', $slug, $cpu)->avg()->onlyBuckets();
    Pulse::record('memory', $slug, $memoryUsed)->avg()->onlyBuckets();
}

it('returns each server snapshot with cpu and memory graphs', function () {
    reportServer('web-1', 'web-1', 35, 2048);
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/servers')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'web-1')
        ->assertJsonPath('data.0.name', 'web-1')
        ->assertJsonPath('data.0.cpu_percent', 35)
        ->assertJsonPath('data.0.memory_used_mb', 2048)
        ->assertJsonPath('data.0.memory_total_mb', 8000)
        ->assertJsonPath('data.0.storage.0', ['directory' => '/', 'used_mb' => 40000, 'total_mb' => 100000])
        ->assertJsonPath('data.0.recently_reported', true)
        ->assertJsonCount(60, 'data.0.graph.timestamps')
        ->assertJsonCount(60, 'data.0.graph.cpu');

    $cpu = $this->getJson('/api/pulse/v1/servers')->json('data.0.graph.cpu');
    expect((float) last($cpu))->toBe(35.0);
});

it('sorts servers', function () {
    reportServer('a', 'alpha', 90, 1000);
    reportServer('b', 'bravo', 10, 5000);
    Pulse::ingest();

    expect(collect($this->getJson('/api/pulse/v1/servers')->json('data'))->pluck('name')->all())->toBe(['alpha', 'bravo'])
        ->and(collect($this->getJson('/api/pulse/v1/servers?sort_by=cpu')->json('data'))->pluck('name')->all())->toBe(['bravo', 'alpha'])
        ->and(collect($this->getJson('/api/pulse/v1/servers?sort_by=memory&sort_direction=desc')->json('data'))->pluck('name')->all())->toBe(['bravo', 'alpha']);
});

it('hides servers that stopped reporting when ignore_after is set', function () {
    $this->travelTo(now()->subMinutes(10));
    reportServer('old', 'old-box', 5, 100);
    Pulse::ingest();
    $this->travelBack();

    reportServer('new', 'new-box', 5, 100);
    Pulse::ingest();

    expect($this->getJson('/api/pulse/v1/servers')->json('data'))->toHaveCount(2);

    $this->getJson('/api/pulse/v1/servers?ignore_after=300')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'new-box');

    $this->getJson('/api/pulse/v1/servers?ignore_after=5+minutes')
        ->assertJsonCount(1, 'data');

    $old = collect($this->getJson('/api/pulse/v1/servers?sort_by=name')->json('data'))->firstWhere('name', 'old-box');
    expect($old['recently_reported'])->toBeFalse();
});

it('validates sort options', function () {
    $this->getJson('/api/pulse/v1/servers?sort_by=disk')->assertStatus(422)->assertJsonValidationErrors('sort_by');
    $this->getJson('/api/pulse/v1/servers?sort_direction=up')->assertStatus(422)->assertJsonValidationErrors('sort_direction');
});

it('rejects an ignore_after it cannot understand', function () {
    $this->getJson('/api/pulse/v1/servers?ignore_after=banana')
        ->assertStatus(422)
        ->assertJsonValidationErrors('ignore_after');
});
