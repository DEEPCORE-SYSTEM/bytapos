<?php

namespace Modules\Ecommerce\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Autenticación de clientes de la tienda única de empresa (URLs sin sucursal).
 */
class AuthenticateStorefrontCustomer
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('customer')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('ecommerce.storefront.login', [
                $request->route('business_id'),
                'redirect' => $request->routeIs('ecommerce.cart*') ? 'cart' : 'account',
            ]);
        }

        return $next($request);
    }
}
