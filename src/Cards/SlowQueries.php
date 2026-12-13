<?php

namespace Sachin\PulseApi\Cards;

use Laravel\Pulse\Recorders\SlowQueries as Recorder;
use Sachin\PulseApi\Support\Key;

class SlowQueries extends SlowListCard
{
    protected function type(): string
    {
        return 'slow_query';
    }

    protected function recorder(): string
    {
        return Recorder::class;
    }

    protected function mapKey(string $key): array
    {
        [$sql, $location] = Key::decode($key, 2);

        return [['sql' => (string) $sql, 'location' => $location], (string) $sql];
    }
}
