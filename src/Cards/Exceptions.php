<?php

namespace Sachin\PulseApi\Cards;

use Carbon\CarbonImmutable;
use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Support\Key;
use Sachin\PulseApi\Support\Period;

/**
 * For exceptions Pulse stores the Unix timestamp as the value, so
 * "max" means "last time it happened", not a duration.
 */
class Exceptions extends Card
{
    public function rules(): array
    {
        return [
            'order_by' => ['sometimes', 'string', 'in:count,latest'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function defaults(): array
    {
        return ['order_by' => 'count', 'limit' => 100];
    }

    public function get(Period $period, array $options): array
    {
        $limit = (int) $options['limit'];

        $rows = Pulse::aggregate(
            'exception',
            ['max', 'count'],
            $period->interval(),
            $options['order_by'] === 'latest' ? 'max' : 'count',
            'desc',
            $limit + 1,
        );

        $data = $rows->take($limit)->map(function ($row) {
            [$class, $location] = Key::decode($row->key, 2);

            return [
                'class' => (string) $class,
                'location' => $location,
                'count' => (int) $row->count,
                'latest_at' => CarbonImmutable::createFromTimestamp((int) $row->max, 'UTC')->toIso8601ZuluString(),
            ];
        })->values()->all();

        return [
            'data' => $data,
            'meta' => [
                'order_by' => $options['order_by'],
                'limit' => $limit,
                'has_more' => $rows->count() > $limit,
            ],
        ];
    }
}
