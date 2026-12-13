<?php

namespace Sachin\PulseApi\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Turns one key of Pulse::graph() output into parallel arrays for charts.
 *
 * Pulse returns: [type => ["Y-m-d H:i:s" => value|null, ... 60 points]]
 * We return:     ['timestamps' => [...ISO 8601 UTC], 'type' => [...numbers|null]]
 *
 * Pulse builds those keys with CarbonImmutable::createFromTimestamp(). In
 * Carbon 3 (required by Laravel 12+) that is always UTC, whatever
 * config('app.timezone') says, so the keys are parsed as UTC. A test running
 * the app in Asia/Kolkata guards this.
 */
class Graph
{
    /**
     * @param  Collection<string, Collection<string, mixed>>|null  $series
     * @param  list<string>  $types
     * @return array<string, list<mixed>>
     */
    public static function flatten(?Collection $series, array $types, bool $float = false): array
    {
        $timestamps = null;
        $result = [];

        foreach ($types as $type) {
            $points = collect($series?->get($type) ?? []);

            $timestamps ??= $points->keys()
                ->map(fn ($time) => CarbonImmutable::parse($time, 'UTC')->toIso8601ZuluString())
                ->values()
                ->all();

            $result[$type] = $points
                ->map(fn ($value) => $value === null ? null : ($float ? round((float) $value, 1) : (int) $value))
                ->values()
                ->all();
        }

        return ['timestamps' => $timestamps ?? [], ...$result];
    }
}
