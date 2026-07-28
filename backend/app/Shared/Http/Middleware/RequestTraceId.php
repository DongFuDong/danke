<?php

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestTraceId
{
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = config('project.trace.header', 'X-Trace-Id');
        $traceId = $request->headers->get($headerName) ?: (string) Str::ulid();

        app()->instance('request.trace_id', $traceId);
        $request->attributes->set('trace_id', $traceId);
        Context::add('trace_id', $traceId);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set($headerName, $traceId);

        return $response;
    }
}
