<?php

namespace Sachin\PulseApi\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laravel\Pulse\PulseServiceProvider;
use Laravel\Sanctum\SanctumServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Sachin\PulseApi\PulseApiServiceProvider;
use Sachin\PulseApi\Tests\Fixtures\User;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            // Livewire is optional at runtime: the suite also runs with it removed
            // (CI job "without Livewire"), which is how the README tells apps to drop it.
            ...(class_exists(LivewireServiceProvider::class) ? [LivewireServiceProvider::class] : []),
            PulseServiceProvider::class,
            SanctumServiceProvider::class,
            PulseApiServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('pulse.enabled', true);
        $app['config']->set('pulse.ingest.driver', 'storage');
        $app['config']->set('auth.providers.users.model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../vendor/laravel/pulse/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../vendor/laravel/sanctum/database/migrations');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Pulse's default gate only allows the "local" environment. Tests that
     * are not about auth open it up for guests too.
     */
    protected function allowPulse(): void
    {
        Gate::define('viewPulse', fn ($user = null) => true);
    }
}
