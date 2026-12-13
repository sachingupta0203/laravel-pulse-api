<?php

namespace Sachin\PulseApi;

use Carbon\CarbonImmutable;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Sachin\PulseApi\Cards\Card;
use Sachin\PulseApi\Support\Period;

/**
 * Runs a card with the same short cache the Livewire cards use
 * (Laravel\Pulse\Livewire\Concerns\RemembersQueries): the result,
 * how long the query took and when it ran are stored together so a
 * cached hit still reports the original query time.
 */
class CardRunner
{
    /**
     * @param  array<string, mixed>  $options
     * @return array{data: mixed, meta: array<string, mixed>}
     */
    public function run(Card $card, Period $period, array $options): array
    {
        $seconds = (int) Config::get('pulse-api.cache_seconds', 5);

        $compute = function () use ($card, $period, $options): array {
            [$result, $ms] = Benchmark::value(fn () => $card->get($period, $options));

            return [$result, round($ms, 2), CarbonImmutable::now('UTC')->toIso8601ZuluString()];
        };

        $cached = false;

        if ($seconds > 0) {
            $store = Cache::store(Config::get('pulse.cache'));
            $key = $this->cacheKey($card, $period, $options);

            // One get() + put() instead of has() + remember(): fewer cache
            // round trips, and we know whether this response came from cache.
            $hit = $store->get($key);

            if (is_array($hit)) {
                $cached = true;
                [$result, $ms, $generatedAt] = $hit;
            } else {
                [$result, $ms, $generatedAt] = $hit = $compute();
                $store->put($key, $hit, $seconds);
            }
        } else {
            [$result, $ms, $generatedAt] = $compute();
        }

        return [
            'data' => $result['data'],
            'meta' => [
                'card' => $card->name(),
                'period' => $period->value,
                'generated_at' => $generatedAt,
                'query_ms' => $ms,
                'cached' => $cached,
                ...($result['meta'] ?? []),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function cacheKey(Card $card, Period $period, array $options): string
    {
        ksort($options);

        // Must start with "laravel:pulse:" so Pulse's CacheInteractions
        // recorder ignores it (Pulse::defaultVendorCacheKeys()). Otherwise
        // every API call would show up as hits/misses on the Cache card.
        return 'laravel:pulse:api:'.$card->name().':'.md5(json_encode($options)).':'.$period->value;
    }
}
