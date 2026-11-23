<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class Timezone
{
    public function handle($request, Closure $next)
    {
        $timezone = config('app.timezone');

        if (session()->has('business.time_zone')) {
            $timezone = $request->session()->get('business.time_zone');
        } else {
            $user = Auth::user();
            if ($user && $user->business) {
                $timezone = $user->business->time_zone;
            } else {
                $timezone = config('app.timezone', 'UTC');
            }
        }

        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        return $next($request);
    }
}