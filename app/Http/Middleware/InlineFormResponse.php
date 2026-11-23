<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;

class InlineFormResponse
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if ($request->header('X-Inline-Form') !== '1' || $request->isMethod('GET') || ! $response instanceof RedirectResponse) {
            return $response;
        }

        $status = $request->session()->get('status');
        if (is_array($status) && array_key_exists('success', $status) && ! $status['success']) {
            $request->session()->forget('status');

            return response()->json([
                'success' => false,
                'message' => $status['msg'] ?? __('messages.something_went_wrong'),
            ], 422);
        }

        return response()->json(['success' => true, 'redirect' => $response->getTargetUrl()]);
    }
}
