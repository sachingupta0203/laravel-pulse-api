<?php

use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\CacheBasedSessionHandler;
use Illuminate\Session\CookieSessionHandler;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Session\NullSessionHandler;
use Sachin\PulseApi\Tests\DisabledTestCase;
use Sachin\PulseApi\Tests\NoDashboardTestCase;
use Sachin\PulseApi\Tests\SanctumTestCase;
use Sachin\PulseApi\Tests\TestCase;

// Newer PHP versions emit a deprecation while loading Laravel's own session
// handlers (missing SessionHandlerInterface::create_sid()). Loading them once
// here, before Laravel installs its error handler, keeps that framework notice
// from failing whichever test happens to touch the session first.
foreach ([ArraySessionHandler::class, FileSessionHandler::class, NullSessionHandler::class, DatabaseSessionHandler::class, CookieSessionHandler::class, CacheBasedSessionHandler::class] as $handler) {
    @class_exists($handler);
}

uses(TestCase::class)->in('Feature', 'Unit');
uses(SanctumTestCase::class)->in('Sanctum');
uses(DisabledTestCase::class)->in('Disabled');
uses(NoDashboardTestCase::class)->in('NoDashboard');
