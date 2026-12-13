# Changelog

## 1.2.0 - 2026-12-13

- `disable_pulse_dashboard` option (`PULSE_API_DISABLE_DASHBOARD`) removes Pulse's `/pulse` route.
- Documented and tested running without Livewire (app-level `composer.json` "replace").
- CI job runs the whole suite with Livewire uninstalled. 102 tests.

## 1.1.0 - 2026-12-11

- `Cache-Control` + `ETag` on every response; `If-None-Match` returns 304.
- Malformed or partial Pulse keys no longer cause a 500 (`Support\Key::decode`).
- `exceptions` returns `location: null` when Pulse location recording is off.
- `dashboard`: 422 for unknown `only` names; meta now has `generated_at` and `cards`.
- Test guarding graph timestamps in a non-UTC app (Asia/Kolkata).
- Laravel Pint code style, GitHub Actions matrix, `composer lint` / `format` scripts.
- 100 tests, 322 assertions.

## 1.0.0 - 2026-12-11

- JSON endpoints for every Pulse card: servers, usage, queues, cache, slow queries,
  slow requests, slow jobs, slow outgoing requests, exceptions.
- `dashboard` (all cards in one call) and `config` endpoints.
- Periods 1_hour, 6_hours, 24_hours, 7_days with aliases 1h, 6h, 24h, 7d.
- 5 second cache per card and option set, in Pulse's cache store.
- Uses Pulse's `viewPulse` gate; Sanctum token setup documented and tested.
- Stops Pulse from recording the API's own requests and cache calls.
- `php artisan pulse-api:demo-data` fills Pulse with 7 days of fake data.
- Tested on Laravel 12 and 13, Pulse 1.8.1 and 1.12.0.
