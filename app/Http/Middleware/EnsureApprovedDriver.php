<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedDriver
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isApprovedDriver(), 403, 'Only approved drivers can do this.');

        return $next($request);
    }
}
