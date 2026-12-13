<?php

namespace Sachin\PulseApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sachin\PulseApi\CardRunner;
use Sachin\PulseApi\Cards;
use Sachin\PulseApi\Http\JsonCache;
use Sachin\PulseApi\Support\Period;

/**
 * Every card in one response, with each card's default options.
 * Handy for a first page load; the frontend can then poll single cards.
 */
class DashboardController
{
    /** @var list<class-string<Cards\Card>> */
    public const CARDS = [
        Cards\Servers::class,
        Cards\Usage::class,
        Cards\Queues::class,
        Cards\Cache::class,
        Cards\SlowQueries::class,
        Cards\Exceptions::class,
        Cards\SlowRequests::class,
        Cards\SlowJobs::class,
        Cards\SlowOutgoingRequests::class,
    ];

    public function __invoke(Request $request, CardRunner $runner): JsonResponse
    {
        $period = Period::fromInput($request->query('period'))
            ?? throw ValidationException::withMessages(['period' => 'The period must be one of: '.implode(', ', Period::values()).'.']);

        $only = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('only', '')))));
        $known = array_map(fn ($class) => app($class)->name(), self::CARDS);

        if ($unknown = array_diff($only, $known)) {
            throw ValidationException::withMessages([
                'only' => 'Unknown card(s): '.implode(', ', $unknown).'. Known: '.implode(', ', $known).'.',
            ]);
        }

        $cards = collect(self::CARDS)
            ->map(fn ($class) => app($class))
            ->when($only !== [], fn ($cards) => $cards->filter(fn ($card) => in_array($card->name(), $only, true)))
            ->mapWithKeys(fn (Cards\Card $card) => [$card->name() => $runner->run($card, $period, $card->defaults())]);

        return JsonCache::respond($request, [
            'data' => $cards->all(),
            'meta' => [
                'period' => $period->value,
                'generated_at' => now('UTC')->toIso8601ZuluString(),
                'cards' => $cards->keys()->all(),
            ],
        ]);
    }
}
