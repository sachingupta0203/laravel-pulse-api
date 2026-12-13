<?php

namespace Sachin\PulseApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Config;
use Sachin\PulseApi\Support\Period;

/**
 * What the frontend needs to draw the dashboard: allowed periods and
 * which recorders are on. Only safe fields are exposed (no ignore
 * patterns, no server names, no secrets).
 */
class ConfigController
{
    public function __invoke(): JsonResponse
    {
        $recorders = collect(Config::get('pulse.recorders', []))
            ->map(fn ($config, $class) => [
                'recorder' => class_basename($class),
                'class' => $class,
                'enabled' => (bool) ($config['enabled'] ?? true),
                'sample_rate' => $config['sample_rate'] ?? null,
                'threshold' => $config['threshold'] ?? null,
            ])->values()->all();

        return response()->json([
            'data' => [
                'pulse_enabled' => (bool) Config::get('pulse.enabled', true),
                'periods' => Period::values(),
                'default_period' => Period::OneHour->value,
                'cache_seconds' => (int) Config::get('pulse-api.cache_seconds', 5),
                'recorders' => $recorders,
            ],
        ]);
    }
}
