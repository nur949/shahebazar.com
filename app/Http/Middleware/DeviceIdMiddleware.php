<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DeviceIdMiddleware
{
    public const COOKIE = 'sb_did';

    // MAC addresses never reach a web server (stripped at the first router),
    // so device-level blocking uses a persistent per-browser UUID cookie:
    // two devices on the same IP get different IDs and can be blocked independently.
    public function handle(Request $request, Closure $next): Response
    {
        $deviceId = $request->cookie(self::COOKIE);

        if (! $deviceId || ! Str::isUuid($deviceId)) {
            $deviceId = (string) Str::uuid();
            $request->attributes->set('device_id', $deviceId);

            /** @var Response $response */
            $response = $next($request);

            return $response->withCookie(cookie(self::COOKIE, $deviceId, 60 * 24 * 365 * 2));
        }

        $request->attributes->set('device_id', $deviceId);

        return $next($request);
    }

    public static function id(Request $request): ?string
    {
        return $request->attributes->get('device_id') ?? $request->cookie(self::COOKIE);
    }
}
