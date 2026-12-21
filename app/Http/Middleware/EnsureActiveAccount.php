<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()->suspended_at !== null, 403);
        if ($request->is('api/v1/admin/*')) {
            abort_unless($request->user()->canEnterAdministration(), 403);
        }

        return $next($request);
    }
}
