<?php

namespace Sachin\PulseApi\Cards;

use Illuminate\Support\Str;
use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Support\Graph;
use Sachin\PulseApi\Support\Period;

/**
 * Queue throughput as 60-point graphs, one per "connection:queue" key.
 */
class Queues extends Card
{
    public const TYPES = ['queued', 'processing', 'processed', 'released', 'failed'];

    public function get(Period $period, array $options): array
    {
        $graphs = Pulse::graph(self::TYPES, 'count', $period->interval());

        $data = $graphs->map(function ($series, $key) {
            $graph = Graph::flatten($series, self::TYPES);

            return [
                'key' => $key,
                'connection' => Str::before($key, ':'),
                'queue' => Str::after($key, ':'),
                'totals' => collect(self::TYPES)
                    ->mapWithKeys(fn ($type) => [$type => array_sum(array_filter($graph[$type], 'is_int'))])
                    ->all(),
                'graph' => $graph,
            ];
        })->values()->all();

        return ['data' => $data];
    }
}
