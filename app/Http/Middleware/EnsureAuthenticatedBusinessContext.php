<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthenticatedBusinessContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $request->hasSession()) {
            return $next($request);
        }

        $sessionUserId = $request->session()->get('user.id');
        $sessionBusinessId = $request->session()->get('user.business_id');

        if ($this->matches($user->getAuthIdentifier(), $sessionUserId)
            && $this->matches($user->business_id, $sessionBusinessId)) {
            return $next($request);
        }

        Log::warning('Authenticated session business context mismatch', [
            'authenticated_user_id' => $user->getAuthIdentifier(),
            'authenticated_business_id' => $user->business_id,
            'session_user_id' => $sessionUserId,
            'session_business_id' => $sessionBusinessId,
            'ip_address' => $request->ip(),
        ]);

        $request->session()->forget(['user', 'business', 'currency', 'financial_year']);
        $request->session()->regenerate();

        abort(403, 'El contexto de la sesión no corresponde al usuario autenticado. Inténtalo nuevamente.');
    }

    private function matches(mixed $expected, mixed $actual): bool
    {
        return $expected !== null
            && $actual !== null
            && hash_equals((string) $expected, (string) $actual);
    }
}
