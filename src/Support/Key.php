<?php

namespace Sachin\PulseApi\Support;

/**
 * Pulse stores most keys as JSON arrays, e.g. ["select ...", "app/X.php:12"].
 * Decoding with JSON_THROW_ON_ERROR would turn one odd row (data written by
 * an older Pulse, a custom recorder, a manual insert) into a 500 for the
 * whole card. This decodes leniently and always returns $size items.
 */
class Key
{
    /**
     * @return list<mixed>
     */
    public static function decode(string $key, int $size): array
    {
        $decoded = json_decode($key, true);

        $parts = is_array($decoded) && array_is_list($decoded) ? $decoded : [$key];

        return array_pad(array_slice($parts, 0, $size), $size, null);
    }
}
