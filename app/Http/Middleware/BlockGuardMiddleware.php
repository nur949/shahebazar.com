<?php

namespace App\Http\Middleware;

use App\Models\BlockedEntry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockGuardMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (BlockedEntry::isBlocked($request->ip(), DeviceIdMiddleware::id($request))) {
            abort(403, 'Access restricted. Please contact support: '.setting('hotline'));
        }

        return $next($request);
    }
}
