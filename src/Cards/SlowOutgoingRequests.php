<?php

namespace Sachin\PulseApi\Cards;

use Laravel\Pulse\Recorders\SlowOutgoingRequests as Recorder;
use Sachin\PulseApi\Support\Key;

class SlowOutgoingRequests extends SlowListCard
{
    protected function type(): string
    {
        return 'slow_outgoing_request';
    }

    protected function recorder(): string
    {
        return Recorder::class;
    }

    protected function mapKey(string $key): array
    {
        [$method, $uri] = Key::decode($key, 2);

        return [['method' => $method, 'uri' => (string) $uri], (string) $uri];
    }
}
