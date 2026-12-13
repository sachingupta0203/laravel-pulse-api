<?php

namespace Sachin\PulseApi\Support;

use Carbon\CarbonInterval;

/**
 * The only windows Pulse pre-aggregates: DatabaseStorage::periods() writes
 * rollups for 60, 360, 1440 and 10080 minutes, and nothing older than
 * 7 days survives trimming. Any other window would return wrong data.
 */
enum Period: string
{
    case OneHour = '1_hour';
    case SixHours = '6_hours';
    case TwentyFourHours = '24_hours';
    case SevenDays = '7_days';

    /**
     * Short aliases accepted from the query string.
     */
    public static function fromInput(?string $value): ?self
    {
        return self::tryFrom(match ($value) {
            null, '' => '1_hour',
            '1h' => '1_hour',
            '6h' => '6_hours',
            '24h' => '24_hours',
            '7d' => '7_days',
            default => $value,
        });
    }

    /**
     * Same mapping as Pulse's Livewire\Concerns\HasPeriod::periodAsInterval().
     */
    public function interval(): CarbonInterval
    {
        return CarbonInterval::hours($this->hours());
    }

    public function hours(): int
    {
        return match ($this) {
            self::OneHour => 1,
            self::SixHours => 6,
            self::TwentyFourHours => 24,
            self::SevenDays => 168,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $period) => $period->value, self::cases());
    }
}
