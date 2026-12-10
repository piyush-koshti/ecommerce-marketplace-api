<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OptionalCustomerAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('sanctum')) {
            auth()->shouldUse('sanctum');
        } elseif ($request->bearerToken()) {
            throw new AuthenticationException;
        }

        return $next($request);
    }
}
