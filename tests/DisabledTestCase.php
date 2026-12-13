<?php

namespace Sachin\PulseApi\Tests;

abstract class DisabledTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('pulse-api.enabled', false);
    }
}
