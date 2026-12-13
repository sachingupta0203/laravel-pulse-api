# sachingupta0203/pulse-api

[![Tests](https://github.com/sachingupta0203/laravel-pulse-api/actions/workflows/tests.yml/badge.svg)](https://github.com/sachingupta0203/laravel-pulse-api/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/sachingupta0203/pulse-api.svg)](https://packagist.org/packages/sachingupta0203/pulse-api)
[![Total Downloads](https://img.shields.io/packagist/dt/sachingupta0203/pulse-api.svg)](https://packagist.org/packages/sachingupta0203/pulse-api)
[![PHP Version](https://img.shields.io/packagist/dependency-v/sachingupta0203/pulse-api/php.svg)](https://packagist.org/packages/sachingupta0203/pulse-api)
[![License](https://img.shields.io/packagist/l/sachingupta0203/pulse-api.svg)](LICENSE.md)

**Build your own Laravel Pulse dashboard.** One `composer require` gives you 11 JSON endpoints
with the same numbers as Pulse's cards, protected by Sanctum, ready for React, Vue or a mobile app.

```bash
composer require sachingupta0203/pulse-api
curl -H "Authorization: Bearer $TOKEN" https://your-app.test/api/pulse/v1/dashboard?period=24h
```

![A React dashboard built on pulse-api](art/dashboard.png)

*A React dashboard reading these endpoints (servers, application usage, exceptions, and more below the fold).*

A read-only JSON API for every [Laravel Pulse](https://pulse.laravel.com) dashboard card,
so you can build your own frontend (React, Vue, mobile…) instead of Pulse's Livewire views.

It reads Pulse's existing tables through Pulse's own storage API
(`Pulse::aggregate()`, `graph()`, `values()`, `aggregateTypes()`, `aggregateTotal()`),
so it shows exactly the same numbers as the dashboard. No new tables, no raw SQL.

- PHP 8.2+, Laravel 12 or 13, Pulse 1.8+
- Tested with Pest: 102 tests, also with Livewire removed (Laravel 12 + 13, Pulse 1.8.1 + 1.12.0)

## Screenshots

These come from an example React dashboard that reads only this package's endpoints, with demo data.

| Queues, cache and slow requests | Slow queries, jobs and outgoing requests |
|---|---|
| ![Queues, cache and slow requests cards](art/queues-cache-requests.png) | ![Slow queries, slow jobs and slow outgoing requests cards](art/slow-queries-jobs.png) |

<details>
<summary>Light mode</summary>

![The same dashboard in light mode](art/light-mode.png)

</details>

## Endpoints

All endpoints are `GET`, live under `/api/pulse/v1`, and accept `?period=`:
`1_hour` (default), `6_hours`, `24_hours`, `7_days` or the aliases `1h`, `6h`, `24h`, `7d`.

| Endpoint | Pulse card | Extra query options |
|---|---|---|
| `/servers` | Servers | `sort_by=name\|cpu\|memory`, `sort_direction=asc\|desc`, `ignore_after=300` or `5 minutes` |
| `/usage` | Application Usage | `type=requests\|slow_requests\|jobs`, `limit=1..100` (default 10) |
| `/queues` | Queues | none |
| `/cache` | Cache | none |
| `/slow-queries` | Slow Queries | `order_by=slowest\|count`, `limit=1..100` (default 100) |
| `/slow-requests` | Slow Requests | same as slow-queries |
| `/slow-jobs` | Slow Jobs | same as slow-queries |
| `/slow-outgoing-requests` | Slow Outgoing Requests | same as slow-queries |
| `/exceptions` | Exceptions | `order_by=count\|latest`, `limit=1..100` |
| `/dashboard` | all of the above | `only=cache,servers` (card names, snake_case) |
| `/config` | — | periods and safe recorder settings |

### Response shape

```json
{
  "data": [
    {
      "sql": "select * from `orders` where `status` = ?",
      "location": "app/Http/Controllers/OrderController.php:42",
      "slowest_ms": 2310,
      "count": 14,
      "threshold_ms": 1000
    }
  ],
  "meta": {
    "card": "slow_queries",
    "period": "1_hour",
    "generated_at": "2026-12-11T10:15:02Z",
    "query_ms": 3.42,
    "cached": false,
    "order_by": "slowest",
    "limit": 100,
    "has_more": false,
    "sample_rate": 1
  }
}
```

- Times are ISO 8601 UTC (`...Z`). Durations are milliseconds.
- Graphs (`queues`, `servers`) are 60 points: `{"timestamps": [...], "cpu": [...], "memory": [...]}`.
  A `null` point means "no data in that bucket", not zero.
- Errors are always JSON: `401`, `403`, `404`, `405`, `422` with `{"message", "errors"}`.
- HTTP caching: every response has `Cache-Control: private, max-age={cache_seconds}` and an `ETag`
  built from `data`. Send `If-None-Match` and you get `304 Not Modified` (no body) when nothing changed.
- `dashboard?only=` rejects unknown card names with a 422 that lists the valid ones.
- One malformed key in Pulse's tables (old data, a custom recorder) never breaks a card: keys are decoded
  leniently and missing parts come back as `null` (e.g. `location` when Pulse's location recording is off).

## Install

```bash
composer require sachingupta0203/pulse-api
```

## Install for local development (path repository)

1. Put this folder at `packages/sachin/pulse-api` in your Laravel app.
2. In the app's `composer.json`:

   ```json
   "repositories": [
       { "type": "path", "url": "packages/sachin/pulse-api", "options": { "symlink": true } }
   ],
   "require": {
       "sachingupta0203/pulse-api": "@dev"
   }
   ```

3. `composer update sachingupta0203/pulse-api` (in Docker: `docker exec -it crm_app composer update sachingupta0203/pulse-api`).
4. Optional: `php artisan vendor:publish --tag=pulse-api-config`.
5. Check: `php artisan route:list --path=api/pulse`.

## Demo data

Fill Pulse with 7 days of realistic fake data so every card has something to show:

```bash
php artisan pulse-api:demo-data          # add --fresh to delete existing Pulse data first
```

It uses `Pulse::record()` / `Pulse::set()` with past timestamps, so the data goes through Pulse's normal aggregation. It asks for confirmation in production.

## Running without Livewire

This package never uses Livewire. Pulse lists `livewire/livewire` as a dependency only for its
own `/pulse` dashboard, so if your frontend replaces that dashboard you can drop Livewire from
**your app** (not from this package, which must not decide that for other apps):

1. Turn off Pulse's dashboard route (it would 500 without Livewire). In `.env`:

   ```env
   PULSE_API_DISABLE_DASHBOARD=true
   ```

2. Tell Composer that Livewire is "provided", so it isn't installed. In your **app's** `composer.json`:

   ```json
   "replace": {
       "livewire/livewire": "*"
   }
   ```

3. `composer update` and `php artisan optimize:clear`.

Recorders, `pulse:check`, `pulse:work`, trimming and every API endpoint keep working: Pulse only
registers its Livewire components when Livewire is loaded. This is tested in CI (the "without
Livewire" job) and was checked in a real Laravel 13 app.

Undo it by removing the `replace` block and running `composer update`.

**Only do step 2 if nothing else in your app uses Livewire** (Filament, Jetstream, Flux and Volt
all do). If something does, keep Livewire and just do step 1. Livewire then costs disk space only:
it loads no JavaScript on pages that don't use it.

## Authorization

By default the API uses the same rule as the Pulse dashboard: the `viewPulse` gate
(Pulse only allows the `local` environment out of the box). Define it in `AppServiceProvider::boot()`:

```php
Gate::define('viewPulse', fn (User $user) => $user->is_admin);
```

### Sanctum tokens for a separate frontend

1. `php artisan install:api` (installs Sanctum) and add `HasApiTokens` to `User`.
2. Register the ability middleware in `bootstrap/app.php`:

   ```php
   ->withMiddleware(function (Middleware $middleware) {
       $middleware->alias([
           'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
       ]);
   })
   ```

3. In `config/pulse-api.php`:

   ```php
   'middleware' => ['api', 'auth:sanctum', 'abilities:pulse:read', \Laravel\Pulse\Http\Middleware\Authorize::class],
   ```

4. Issue a token: `$user->createToken('pulse-frontend', ['pulse:read'])->plainTextToken`
5. Call: `curl -H "Authorization: Bearer <token>" http://localhost:8080/api/pulse/v1/slow-queries?period=24h`

A request needs a valid token (else 401), the `pulse:read` ability (else 403) and a user the
`viewPulse` gate allows (else 403).

## Configuration (`config/pulse-api.php`)

| Key | Env | Default | Meaning |
|---|---|---|---|
| `enabled` | `PULSE_API_ENABLED` | `true` | Register the routes at all |
| `domain` | `PULSE_API_DOMAIN` | `null` | Optional route domain |
| `prefix` | `PULSE_API_PREFIX` | `api/pulse` | Routes go under `{prefix}/v1` |
| `middleware` | — | `['api', Authorize::class]` | See Authorization |
| `cache_seconds` | `PULSE_API_CACHE_SECONDS` | `5` | Per-card cache, `0` turns it off |
| `ignore_own_requests` | `PULSE_API_IGNORE_OWN_REQUESTS` | `true` | Stop Pulse recording calls to this API |
| `disable_pulse_dashboard` | `PULSE_API_DISABLE_DASHBOARD` | `false` | Remove Pulse's `/pulse` Livewire dashboard route |

## How it works (short)

```
GET /api/pulse/v1/slow-queries?period=6h&order_by=count
 └─ ForceJsonResponse → api → Authorize (viewPulse)
     └─ CardController (route default "card" = Cards\SlowQueries)
         ├─ Period::fromInput('6h') → Period::SixHours (else 422)
         ├─ $request->validate($card->rules()) merged over $card->defaults()
         └─ CardRunner::run()  → cache hit? return it
               └─ SlowQueries::get() → Pulse::aggregate('slow_query', ['max','count'], 6h, 'count', 'desc', 101)
```

## Testing

```bash
composer install
composer test     # Pest
composer lint     # Pint, code style check
composer format   # Pint, fix code style
```

GitHub Actions (`.github/workflows/tests.yml`) runs style + tests on PHP 8.2–8.4, Laravel 12 and 13, Pulse 1.8 and latest.

## License

MIT
