<?php

namespace Sachin\PulseApi\Tests;

abstract class NoDashboardTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('pulse-api.disable_pulse_dashboard', true);
    }
}
