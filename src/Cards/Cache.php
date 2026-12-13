<?php

namespace Sachin\PulseApi\Cards;

use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Support\Period;

class Cache extends Card
{
    public function get(Period $period, array $options): array
    {
        $types = ['cache_hit', 'cache_miss'];

        $totals = Pulse::aggregateTotal($types, 'count', $period->interval());
        $hits = (int) ($totals['cache_hit'] ?? 0);
        $misses = (int) ($totals['cache_miss'] ?? 0);

        $keys = Pulse::aggregateTypes($types, 'count', $period->interval())
            ->map(fn ($row) => [
                'key' => $row->key,
                'hits' => $h = (int) ($row->cache_hit ?? 0),
                'misses' => $m = (int) ($row->cache_miss ?? 0),
                'hit_rate' => self::rate($h, $m),
            ])->values()->all();

        return [
            'data' => [
                'totals' => [
                    'hits' => $hits,
                    'misses' => $misses,
                    'hit_rate' => self::rate($hits, $misses),
                ],
                'keys' => $keys,
            ],
        ];
    }

    /** Percentage with 2 decimals, or null when there is nothing to divide. */
    private static function rate(int $hits, int $misses): ?float
    {
        $total = $hits + $misses;

        return $total === 0 ? null : round($hits / $total * 100, 2);
    }
}
