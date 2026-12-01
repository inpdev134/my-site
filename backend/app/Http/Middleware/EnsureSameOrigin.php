<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSameOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->headers->get('origin') ?: $request->headers->get('referer');

        if (! $candidate) {
            return response('Forbidden', 403);
        }

        $host = parse_url($candidate, PHP_URL_HOST);

        $allowed = array_filter(array_map(
            'trim',
            explode(',', (string) config('app.allowed_hosts', ''))
        ));

        if (! $allowed) {
            $allowed = [parse_url((string) config('app.url', ''), PHP_URL_HOST)];
        }

        $allowed = array_filter($allowed);

        if (! $host || ! in_array($host, $allowed, true)) {
            return response('Forbidden', 403);
        }

        return $next($request);
    }
}
