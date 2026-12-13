<?php

namespace Sachin\PulseApi\Cards;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Support\Graph;
use Sachin\PulseApi\Support\Period;

/**
 * Servers card: the latest snapshot comes from pulse_values ("system"),
 * the CPU/memory history from pulse_aggregates via graph(..., 'avg').
 */
class Servers extends Card
{
    public function rules(): array
    {
        return [
            'ignore_after' => ['sometimes', 'nullable', 'string', 'max:50', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value !== null && self::seconds($value) === null) {
                    $fail('The ignore_after must be seconds (300) or an interval like "5 minutes".');
                }
            }],
            'sort_by' => ['sometimes', 'string', 'in:name,cpu,memory'],
            'sort_direction' => ['sometimes', 'string', 'in:asc,desc'],
        ];
    }

    public function defaults(): array
    {
        return ['ignore_after' => null, 'sort_by' => 'name', 'sort_direction' => 'asc'];
    }

    public function get(Period $period, array $options): array
    {
        $graphs = Pulse::graph(['cpu', 'memory'], 'avg', $period->interval());
        $ignoreAfter = self::seconds($options['ignore_after']);

        $servers = Pulse::values('system')
            ->map(function ($system, $slug) use ($graphs, $ignoreAfter) {
                $updatedAt = CarbonImmutable::createFromTimestamp($system->timestamp, 'UTC');

                if ($ignoreAfter !== null && $updatedAt->addSeconds($ignoreAfter)->isPast()) {
                    return null;
                }

                $values = json_decode($system->value, flags: JSON_THROW_ON_ERROR);

                return [
                    'slug' => $slug,
                    'name' => (string) $values->name,
                    'cpu_percent' => (int) $values->cpu,
                    'memory_used_mb' => (int) $values->memory_used,
                    'memory_total_mb' => (int) $values->memory_total,
                    'storage' => collect($values->storage)->map(fn ($disk) => [
                        'directory' => $disk->directory,
                        'used_mb' => (int) $disk->used,
                        'total_mb' => (int) $disk->total,
                    ])->values()->all(),
                    'updated_at' => $updatedAt->toIso8601ZuluString(),
                    'recently_reported' => $updatedAt->isAfter(now()->subSeconds(30)),
                    'graph' => Graph::flatten($graphs->get($slug), ['cpu', 'memory'], float: true),
                ];
            })
            ->filter();

        $sortKey = match ($options['sort_by']) {
            'cpu' => 'cpu_percent',
            'memory' => 'memory_used_mb',
            default => 'name',
        };

        return [
            'data' => $servers->sortBy($sortKey, descending: $options['sort_direction'] === 'desc')->values()->all(),
            'meta' => [
                'sort_by' => $options['sort_by'],
                'sort_direction' => $options['sort_direction'],
            ],
        ];
    }

    /** Accepts "300" (seconds) or "5 minutes", like the Livewire card. */
    private static function seconds(?string $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        try {
            $seconds = (int) CarbonInterval::createFromDateString($value)->totalSeconds;
        } catch (\Throwable) {
            return null;
        }

        return $seconds > 0 ? $seconds : null;
    }
}
