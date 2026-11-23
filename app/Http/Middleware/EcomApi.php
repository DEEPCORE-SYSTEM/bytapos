<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

class EcomApi
{
    public function handle($request, Closure $next)
    {
        $token = $request->header('API-TOKEN');
        $ecomApiSettingClass = '\\Modules\\Ecommerce\\Entities\\EcomApiSetting';
        
        if (! class_exists($ecomApiSettingClass)) {
            return response()->json(['error' => 'Ecommerce module not installed'], 503);
        }
        $is_api_settings_exists = DB::table('ecom_api_settings')
            ->where('api_token', $token)
            ->exists();

        if (! $is_api_settings_exists) {
            return response()->json(['error' => 'Invalid Request'], 401);
        }

        return $next($request);
    }
}
