<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Bearer token check for the ingest endpoint. No configured token means the endpoint is closed. */
class EnsureIngestToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('kpi.ingest_token');
        $given = (string) $request->bearerToken();

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Invalid or missing ingest token.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        return $next($request);
    }
}
