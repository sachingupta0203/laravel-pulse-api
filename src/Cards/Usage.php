<?php

namespace Sachin\PulseApi\Cards;

use Laravel\Pulse\Facades\Pulse;
use Sachin\PulseApi\Support\Period;

/**
 * Top users by requests, slow requests or dispatched jobs.
 * The aggregate key is the user id; Pulse::resolveUsers() turns ids
 * into {name, extra, avatar} using the app's user resolver.
 */
class Usage extends Card
{
    private const TYPES = [
        'requests' => 'user_request',
        'slow_requests' => 'slow_user_request',
        'jobs' => 'user_job',
    ];

    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'string', 'in:'.implode(',', array_keys(self::TYPES))],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function defaults(): array
    {
        return ['type' => 'requests', 'limit' => 10];
    }

    public function get(Period $period, array $options): array
    {
        $limit = (int) $options['limit'];

        $rows = Pulse::aggregate(self::TYPES[$options['type']], 'count', $period->interval(), limit: $limit + 1);
        $rows = $rows->values();

        $users = Pulse::resolveUsers($rows->take($limit)->pluck('key'));

        $data = $rows->take($limit)->map(function ($row) use ($users) {
            $user = $users->find($row->key);

            return [
                'user_id' => $row->key,
                'name' => $user->name ?? null,
                'extra' => $user->extra ?? null,
                'avatar' => $user->avatar ?? null,
                'count' => (int) $row->count,
            ];
        })->all();

        return [
            'data' => $data,
            'meta' => [
                'type' => $options['type'],
                'limit' => $limit,
                'has_more' => $rows->count() > $limit,
            ],
        ];
    }
}
