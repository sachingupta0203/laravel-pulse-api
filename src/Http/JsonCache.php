<?php

namespace Sachin\PulseApi\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

/**
 * Adds browser/proxy caching to a JSON response:
 *  - Cache-Control: private, max-age={cache_seconds} (private: it is admin
 *    data, so shared caches like a CDN must not keep it).
 *  - ETag from the data only (not meta, which changes every call), so a
 *    poller sending If-None-Match gets a 304 with no body when nothing changed.
 */
class JsonCache
{
    /**
     * @param  array{data: mixed, meta?: array<string, mixed>}  $payload
     */
    public static function respond(Request $request, array $payload): JsonResponse
    {
        $response = response()->json($payload);

        $seconds = max(0, (int) Config::get('pulse-api.cache_seconds', 5));
        $response->headers->set('Cache-Control', $seconds > 0 ? "private, max-age={$seconds}" : 'no-store, private');
        $response->setEtag(md5((string) json_encode($payload['data'])));

        // isNotModified() compares If-None-Match and turns the response into a 304.
        $response->isNotModified($request);

        return $response;
    }
}
