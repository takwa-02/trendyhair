<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;

class Localization
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (request()->segment(1) == 'api') {
            $lang = 'en';

            if (request()->hasHeader('lang')) {
                $lang = request()->header('lang');
            }

            app()->setLocale($lang);

            if (\auth()->check()) {
                \auth()->user()->lang = $lang;
                \auth()->user()->save();
            }

            Carbon::setLocale($lang);

        }

        return $next($request);
    }
}
