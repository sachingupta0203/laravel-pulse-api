<?php

use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Tests\Fixtures\User;

beforeEach(fn () => $this->allowPulse());

it('lists the top users by requests with name, email and avatar', function () {
    $taylor = User::create(['name' => 'Taylor', 'email' => 'taylor@example.com']);
    $jess = User::create(['name' => 'Jess', 'email' => 'jess@example.com']);

    foreach (range(1, 3) as $i) {
        Pulse::record('user_request', (string) $taylor->id)->count();
    }
    Pulse::record('user_request', (string) $jess->id)->count();
    Pulse::ingest();

    $response = $this->getJson('/api/pulse/v1/usage')->assertOk();

    $response
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.user_id', (string) $taylor->id)
        ->assertJsonPath('data.0.name', 'Taylor')
        ->assertJsonPath('data.0.extra', 'taylor@example.com')
        ->assertJsonPath('data.0.count', 3)
        ->assertJsonPath('data.1.name', 'Jess')
        ->assertJsonPath('meta.type', 'requests')
        ->assertJsonPath('meta.limit', 10);

    expect($response->json('data.0.avatar'))->toStartWith('https://gravatar.com/avatar/');
});

it('switches between requests, slow requests and jobs', function (string $type, string $pulseType) {
    $user = User::create(['name' => 'Ana', 'email' => 'ana@example.com']);

    Pulse::record($pulseType, (string) $user->id)->count();
    Pulse::ingest();

    $this->getJson("/api/pulse/v1/usage?type={$type}")
        ->assertJsonPath('data.0.name', 'Ana')
        ->assertJsonPath('meta.type', $type);
})->with([
    ['requests', 'user_request'],
    ['slow_requests', 'slow_user_request'],
    ['jobs', 'user_job'],
]);

it('falls back to "ID: x" for deleted users', function () {
    Pulse::record('user_request', '999')->count();
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/usage')
        ->assertJsonPath('data.0.name', 'ID: 999');
});

it('rejects an unknown usage type', function () {
    $this->getJson('/api/pulse/v1/usage?type=logins')
        ->assertStatus(422)
        ->assertJsonValidationErrors('type');
});
