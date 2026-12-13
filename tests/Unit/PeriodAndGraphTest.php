<?php

use Sachin\PulseApi\Support\Graph;
use Sachin\PulseApi\Support\Period;

it('maps input to periods', function () {
    expect(Period::fromInput(null))->toBe(Period::OneHour)
        ->and(Period::fromInput(''))->toBe(Period::OneHour)
        ->and(Period::fromInput('7d'))->toBe(Period::SevenDays)
        ->and(Period::fromInput('24_hours'))->toBe(Period::TwentyFourHours)
        ->and(Period::fromInput('2h'))->toBeNull();
});

it('converts periods to hours like Pulse HasPeriod', function () {
    expect(array_map(fn ($p) => $p->hours(), Period::cases()))->toBe([1, 6, 24, 168])
        ->and(Period::SixHours->interval()->totalMinutes)->toEqual(360);
});

it('flattens a graph into parallel arrays and keeps gaps as null', function () {
    $series = collect([
        'cpu' => collect(['2026-12-11 10:00:00' => '12.345', '2026-12-11 10:01:00' => null]),
        'memory' => collect(['2026-12-11 10:00:00' => '1024', '2026-12-11 10:01:00' => '2048.5']),
    ]);

    expect(Graph::flatten($series, ['cpu', 'memory'], float: true))->toBe([
        'timestamps' => ['2026-12-11T10:00:00Z', '2026-12-11T10:01:00Z'],
        'cpu' => [12.3, null],
        'memory' => [1024.0, 2048.5],
    ])->and(Graph::flatten($series, ['memory']))->toBe([
        'timestamps' => ['2026-12-11T10:00:00Z', '2026-12-11T10:01:00Z'],
        'memory' => [1024, 2048],
    ])->and(Graph::flatten(null, ['cpu']))->toBe(['timestamps' => [], 'cpu' => []]);
});
