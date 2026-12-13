<?php

use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Recorders\SlowJobs as SlowJobsRecorder;
use Laravel\Pulse\Recorders\SlowOutgoingRequests as SlowOutgoingRecorder;
use Laravel\Pulse\Recorders\SlowRequests as SlowRequestsRecorder;

beforeEach(fn () => $this->allowPulse());

it('lists slow requests', function () {
    config(['pulse.recorders.'.SlowRequestsRecorder::class.'.threshold' => 1000]);

    Pulse::record('slow_request', json_encode(['GET', '/reports', 'App\Http\Controllers\ReportController@index']), 1800)->max()->count();
    Pulse::record('slow_request', json_encode(['GET', '/reports', 'App\Http\Controllers\ReportController@index']), 1200)->max()->count();
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-requests')
        ->assertOk()
        ->assertJsonPath('data.0', [
            'method' => 'GET',
            'uri' => '/reports',
            'action' => 'App\Http\Controllers\ReportController@index',
            'slowest_ms' => 1800,
            'count' => 2,
            'threshold_ms' => 1000,
        ])
        ->assertJsonPath('meta.card', 'slow_requests');
});

it('lists slow jobs, whose key is a plain class name', function () {
    config(['pulse.recorders.'.SlowJobsRecorder::class.'.threshold' => 1000]);

    Pulse::record('slow_job', 'App\Jobs\SendInvoice', 4000)->max()->count();
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-jobs')
        ->assertOk()
        ->assertJsonPath('data.0', [
            'job' => 'App\Jobs\SendInvoice',
            'slowest_ms' => 4000,
            'count' => 1,
            'threshold_ms' => 1000,
        ]);
});

it('lists slow outgoing requests', function () {
    config(['pulse.recorders.'.SlowOutgoingRecorder::class.'.threshold' => 1000]);

    Pulse::record('slow_outgoing_request', json_encode(['POST', 'https://api.stripe.com/v1/charges']), 2100)->max()->count();
    Pulse::ingest();

    $this->getJson('/api/pulse/v1/slow-outgoing-requests')
        ->assertOk()
        ->assertJsonPath('data.0.method', 'POST')
        ->assertJsonPath('data.0.uri', 'https://api.stripe.com/v1/charges')
        ->assertJsonPath('data.0.slowest_ms', 2100);
});
