<?php

use Illuminate\Support\Facades\Gate;
use Sachin\PulseApi\Tests\Fixtures\User;

beforeEach(function () {
    Gate::define('viewPulse', fn ($user = null) => $user?->email === 'admin@example.com');
    $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com']);
});

it('returns 401 without a token', function () {
    $this->getJson('/api/pulse/v1/cache')->assertUnauthorized();
});

it('works with a bearer token that has the pulse:read ability', function () {
    $token = $this->admin->createToken('frontend', ['pulse:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/pulse/v1/cache')->assertOk();
});

it('returns 403 when the token lacks the pulse:read ability', function () {
    $token = $this->admin->createToken('frontend', ['orders:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/pulse/v1/cache')->assertForbidden();
});

it('returns 403 when the user fails the viewPulse gate even with the ability', function () {
    $user = User::create(['name' => 'Someone', 'email' => 'someone@example.com']);
    $token = $user->createToken('frontend', ['pulse:read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/pulse/v1/cache')->assertForbidden();
});

it('rejects an invalid token', function () {
    $this->withToken('1|not-a-real-token')->getJson('/api/pulse/v1/cache')->assertUnauthorized();
});
