<?php

namespace Sachin\PulseApi\Tests;

use Laravel\Pulse\Http\Middleware\Authorize;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

/**
 * Same app, but configured the way the README recommends for a
 * separate frontend: Sanctum token + "pulse:read" ability + viewPulse gate.
 */
abstract class SanctumTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['router']->aliasMiddleware('abilities', CheckAbilities::class);

        $app['config']->set('pulse-api.middleware', ['api', 'auth:sanctum', 'abilities:pulse:read', Authorize::class]);
    }
}
