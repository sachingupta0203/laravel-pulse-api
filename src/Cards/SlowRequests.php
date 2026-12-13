<?php

namespace Sachin\PulseApi\Cards;

use Laravel\Pulse\Recorders\SlowRequests as Recorder;
use Sachin\PulseApi\Support\Key;

class SlowRequests extends SlowListCard
{
    protected function type(): string
    {
        return 'slow_request';
    }

    protected function recorder(): string
    {
        return Recorder::class;
    }

    protected function mapKey(string $key): array
    {
        [$method, $uri, $action] = Key::decode($key, 3);

        return [['method' => $method, 'uri' => (string) $uri, 'action' => $action], (string) $uri];
    }
}
