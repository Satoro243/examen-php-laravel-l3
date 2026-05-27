<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RateLimited
{
    public function handle(Request $request, Closure $next, int $maxAttempts = 5, int $decayMinutes = 1): Response
    {
        $key = 'rate_limit:'.$request->ip().':'.$request->path();

        $attempts = Cache::get($key, 0);

        if ($attempts >= $maxAttempts) {
            return back()->with('error', 'Trop de tentatives. Réessayez dans '.$decayMinutes.' minute(s).');
        }

        Cache::put($key, $attempts + 1, now()->addMinutes($decayMinutes));

        return $next($request);
    }
}
