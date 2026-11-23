<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermittedLocationContext
{
    private const LOCATION_INPUTS = [
        'location_id',
        'location_ids',
        'business_location_id',
        'transfer_location_id',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! method_exists($user, 'permitted_locations')) {
            return $next($request);
        }

        $permittedLocations = $user->permitted_locations();

        if ($permittedLocations === 'all') {
            return $next($request);
        }

        $permittedLocations = array_map('strval', (array) $permittedLocations);

        foreach ($this->requestedLocationIds($request) as $locationId) {
            if (! in_array((string) $locationId, $permittedLocations, true)) {
                Log::warning('Unauthorized business location requested', [
                    'authenticated_user_id' => $user->getAuthIdentifier(),
                    'authenticated_business_id' => $user->business_id,
                    'requested_location_id' => $locationId,
                    'ip_address' => $request->ip(),
                ]);

                abort(403, 'No tienes permiso para acceder a esta sucursal.');
            }
        }

        return $next($request);
    }

    private function requestedLocationIds(Request $request): array
    {
        $locationIds = [];

        foreach (self::LOCATION_INPUTS as $input) {
            $value = $request->input($input);

            if ($input === 'location_id' && $request->route($input) !== null) {
                $value = [$value, $request->route($input)];
            }

            foreach ($this->flatten($value) as $locationId) {
                if ($locationId !== null && $locationId !== '' && $locationId !== 'all') {
                    $locationIds[] = $locationId;
                }
            }
        }

        return array_values(array_unique($locationIds, SORT_REGULAR));
    }

    private function flatten(mixed $value): array
    {
        if (! is_array($value)) {
            return [$value];
        }

        $flattened = [];

        array_walk_recursive($value, static function ($item) use (&$flattened): void {
            $flattened[] = $item;
        });

        return $flattened;
    }
}
