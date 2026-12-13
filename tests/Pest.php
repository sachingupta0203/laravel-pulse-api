<?php

use Sachin\PulseApi\Tests\DisabledTestCase;
use Sachin\PulseApi\Tests\NoDashboardTestCase;
use Sachin\PulseApi\Tests\SanctumTestCase;
use Sachin\PulseApi\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');
uses(SanctumTestCase::class)->in('Sanctum');
uses(DisabledTestCase::class)->in('Disabled');
uses(NoDashboardTestCase::class)->in('NoDashboard');
