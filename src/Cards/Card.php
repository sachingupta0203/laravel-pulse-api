<?php

namespace Sachin\PulseApi\Cards;

use Illuminate\Support\Str;
use Sachin\PulseApi\Support\Period;

/**
 * One Pulse dashboard card, exposed as JSON.
 *
 * A card only knows how to READ Pulse storage for a period. Validation,
 * caching, timing and the response envelope live in CardController and
 * CardRunner, so every card stays small and easy to test.
 */
abstract class Card
{
    /**
     * Extra query-string rules for this card (period is handled globally).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Default values for the options in rules().
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [];
    }

    /**
     * Read the card's data.
     *
     * @param  array<string, mixed>  $options  validated options merged over defaults()
     * @return array{data: mixed, meta?: array<string, mixed>}
     */
    abstract public function get(Period $period, array $options): array;

    /**
     * Short name used in cache keys and the dashboard payload.
     */
    public function name(): string
    {
        return Str::snake(class_basename(static::class));
    }
}
