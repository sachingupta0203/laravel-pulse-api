<?php

use Sachin\PulseApi\Tests\DisabledTestCase;
use Sachin\PulseApi\Tests\NoDashboardTestCase;
use Sachin\PulseApi\Tests\SanctumTestCase;
use Sachin\PulseApi\Tests\TestCase;

// Newer PHP versions emit a deprecation while loading Laravel's own session
// handlers (missing SessionHandlerInterface::create_sid()). Loading them once
// here, before Laravel installs its error handler, keeps that framework notice
// from failing whichever test happens to touch the session first.
foreach ([\Illuminate\Session\ArraySessionHandler::class, \Illuminate\Session\FileSessionHandler::class, \Illuminate\Session\NullSessionHandler::class, \Illuminate\Session\DatabaseSessionHandler::class, \Illuminate\Session\CookieSessionHandler::class, \Illuminate\Session\CacheBasedSessionHandler::class] as $handler) {
    @class_exists($handler);
}

uses(TestCase::class)->in('Feature', 'Unit');
uses(SanctumTestCase::class)->in('Sanctum');
uses(DisabledTestCase::class)->in('Disabled');
uses(NoDashboardTestCase::class)->in('NoDashboard');
