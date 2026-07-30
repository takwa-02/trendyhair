<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Authenticate extends \Illuminate\Auth\Middleware\Authenticate
{
    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */

    protected function redirectTo($request)
    {
        if (!$request->expectsJson()) {
            // Check guard and redirect accordingly
            return route('login'); // Default redirect to admin login
        }
    }
}
