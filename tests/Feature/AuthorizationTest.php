<?php

use Illuminate\Support\Facades\Gate;
use Sachin\PulseApi\Tests\Fixtures\User;

it('uses the viewPulse gate, which denies outside local by default', function () {
    $this->getJson('/api/pulse/v1/slow-queries')->assertForbidden();
});

it('returns 403 as JSON even without an Accept header', function () {
    $this->get('/api/pulse/v1/servers')
        ->assertForbidden()
        ->assertHeader('content-type', 'application/json');
});

it('allows users the gate allows and blocks the rest', function () {
    Gate::define('viewPulse', fn ($user = null) => $user?->email === 'admin@example.com');

    $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $other = User::create(['name' => 'Other', 'email' => 'other@example.com']);

    $this->actingAs($admin)->getJson('/api/pulse/v1/cache')->assertOk();
    $this->actingAs($other)->getJson('/api/pulse/v1/cache')->assertForbidden();
});

it('protects every endpoint', function (string $path) {
    $this->getJson("/api/pulse/v1/{$path}")->assertForbidden();
})->with([
    'servers', 'usage', 'queues', 'cache', 'slow-queries', 'slow-requests',
    'slow-jobs', 'slow-outgoing-requests', 'exceptions', 'dashboard', 'config',
]);
