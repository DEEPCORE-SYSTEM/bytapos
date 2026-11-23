<?php

namespace App\Http\Middleware;

use App\Utils\ModuleUtil;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionModule
{
    public function __construct(private readonly ModuleUtil $moduleUtil) {}

    public function handle(Request $request, Closure $next, string $permission, string $businessParameter = 'business_id'): Response
    {
        $user = $request->user();
        if ($user && $user->can('superadmin')) {
            return $next($request);
        }

        $routeBusiness = $request->route($businessParameter);
        $businessId = $routeBusiness instanceof Model ? $routeBusiness->getKey() : $routeBusiness;
        $businessId = $businessId ?: optional($user)->business_id;
        $businessId = $businessId ?: ($request->hasSession() ? $request->session()->get('user.business_id') : null);

        abort_unless(
            $businessId && $this->moduleUtil->hasBusinessSubscriptionPermission((int) $businessId, $permission),
            403,
            'This module is not included in the active subscription.'
        );

        return $next($request);
    }
}
