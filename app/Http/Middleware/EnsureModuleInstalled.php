<?php

namespace App\Http\Middleware;

use App\Utils\ModuleUtil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleInstalled
{
    public function __construct(private readonly ModuleUtil $moduleUtil) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless($this->moduleUtil->isModuleInstalled($module), 404);

        return $next($request);
    }
}
