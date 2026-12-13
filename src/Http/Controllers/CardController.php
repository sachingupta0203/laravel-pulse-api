<?php

namespace Sachin\PulseApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sachin\PulseApi\CardRunner;
use Sachin\PulseApi\Cards\Card;
use Sachin\PulseApi\Http\JsonCache;
use Sachin\PulseApi\Support\Period;

/**
 * One controller for every card. The route says which card to run via
 * ->defaults('card', CardClass::class), which keeps routes cacheable
 * (no closures) and means adding a card is one class + one route line.
 */
class CardController
{
    public function __invoke(Request $request, CardRunner $runner): JsonResponse
    {
        /** @var Card $card */
        $card = app($request->route()->defaults['card']);

        [$period, $options] = self::input($request, $card);

        return JsonCache::respond($request, $runner->run($card, $period, $options));
    }

    /**
     * Validate ?period= and the card's own options.
     *
     * @return array{0: Period, 1: array<string, mixed>}
     */
    public static function input(Request $request, Card $card): array
    {
        $period = Period::fromInput($request->query('period'));

        if ($period === null) {
            throw ValidationException::withMessages([
                'period' => 'The period must be one of: '.implode(', ', Period::values()).' (or 1h, 6h, 24h, 7d).',
            ]);
        }

        $options = [...$card->defaults(), ...$request->validate($card->rules())];

        return [$period, $options];
    }
}
