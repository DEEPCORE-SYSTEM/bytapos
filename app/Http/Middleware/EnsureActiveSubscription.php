<?php

namespace App\Http\Middleware;

use App\Utils\ModuleUtil;
use Closure;
use Illuminate\Http\Request;

class EnsureActiveSubscription
{
    public function __construct(private readonly ModuleUtil $moduleUtil) {}

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->can('superadmin')) {
            return $next($request);
        }

        $businessId = optional($user)->business_id;
        $businessId = $businessId ?: ($request->hasSession() ? $request->session()->get('user.business_id') : null);

        if (! $businessId || ! $this->moduleUtil->isSubscribed((int) $businessId)) {
            if ($request->expectsJson() || $request->is('api/*', 'connector/api/*')) {
                return response()->json([
                    'success' => false,
                    'code' => 'subscription_required',
                    'message' => __('superadmin::lang.subscription_expired'),
                ], 403);
            }

            return redirect()->route('subscription.index')->with('status', [
                'success' => 0,
                'msg' => __('superadmin::lang.subscription_expired'),
            ]);
        }

        return $next($request);
    }
}
