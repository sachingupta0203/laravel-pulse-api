<?php

namespace Sachin\PulseApi\Cards;

use Laravel\Pulse\Recorders\SlowJobs as Recorder;

class SlowJobs extends SlowListCard
{
    protected function type(): string
    {
        return 'slow_job';
    }

    protected function recorder(): string
    {
        return Recorder::class;
    }

    // Unlike the others, the key is the plain job class name, not JSON.
    protected function mapKey(string $key): array
    {
        return [['job' => $key], $key];
    }
}
