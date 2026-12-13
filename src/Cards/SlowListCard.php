<?php

namespace Sachin\PulseApi\Cards;

use Illuminate\Support\Facades\Config;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Recorders\Concerns\Thresholds;
use Sachin\PulseApi\Support\Period;

/**
 * Shared logic for the "top N slow things" cards. They all read the same
 * shape from Pulse: aggregate(type, ['max', 'count']) where max is the
 * slowest duration in ms and count is how many times it went over threshold.
 */
abstract class SlowListCard extends Card
{
    use Thresholds;

    /** The pulse_entries / pulse_aggregates type, e.g. "slow_query". */
    abstract protected function type(): string;

    /** The recorder class whose config holds the threshold. */
    abstract protected function recorder(): string;

    /**
     * Turn the stored key into fields. Return [fields, thresholdKey].
     *
     * @return array{0: array<string, mixed>, 1: string}
     */
    abstract protected function mapKey(string $key): array;

    public function rules(): array
    {
        return [
            'order_by' => ['sometimes', 'string', 'in:slowest,count'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function defaults(): array
    {
        return ['order_by' => 'slowest', 'limit' => 100];
    }

    public function get(Period $period, array $options): array
    {
        $limit = (int) $options['limit'];

        // Ask for one extra row: if it comes back, there is more data.
        $rows = Pulse::aggregate(
            $this->type(),
            ['max', 'count'],
            $period->interval(),
            $options['order_by'] === 'count' ? 'count' : 'max',
            'desc',
            $limit + 1,
        );

        $data = $rows->take($limit)->map(function ($row) {
            [$fields, $thresholdKey] = $this->mapKey($row->key);

            return [
                ...$fields,
                'slowest_ms' => (int) $row->max,
                'count' => (int) $row->count,
                'threshold_ms' => $this->threshold($thresholdKey, $this->recorder()),
            ];
        })->values()->all();

        return [
            'data' => $data,
            'meta' => [
                'order_by' => $options['order_by'],
                'limit' => $limit,
                'has_more' => $rows->count() > $limit,
                'sample_rate' => Config::get('pulse.recorders.'.$this->recorder().'.sample_rate', 1),
            ],
        ];
    }
}
