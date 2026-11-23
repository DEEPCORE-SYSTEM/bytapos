<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticateCustomer
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('customer')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('ecommerce.storefront.login', [
                $request->route('business_id'),
                $request->route('location_id'),
                'redirect' => $this->redirectTarget($request),
            ]);
        }

        return $next($request);
    }

    private function redirectTarget(Request $request): string
    {
        return $request->routeIs('ecommerce.cart*') ? 'cart' : 'account';
    }
}
