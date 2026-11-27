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

        if (! is_string($token) || $token === '') {
            return response()->json(['error' => 'Invalid Request'], 401);
        }

        $setting = DB::table('ecom_api_settings')
            ->where('api_token', $token)
            ->first();

        if ($setting === null || ! hash_equals((string) $setting->api_token, $token)) {
            return response()->json(['error' => 'Invalid Request'], 401);
        }

        // El token debe pertenecer a la misma empresa que el usuario autenticado.
        // Si la tabla no permite asociar el token a una empresa, se rechaza (fail closed).
        $tokenBusinessId = $setting->business_id ?? null;
        $user = $request->user();

        if ($tokenBusinessId === null || $user === null || (int) $tokenBusinessId !== (int) $user->business_id) {
            return response()->json(['error' => 'Invalid Request'], 401);
        }

        return $next($request);
    }
}
