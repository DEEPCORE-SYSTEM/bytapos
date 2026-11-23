<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsurePermittedLocationContext;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EnsurePermittedLocationContextTest extends TestCase
{
    public function test_permitted_location_input_is_allowed(): void
    {
        $request = $this->requestForLocation('20');

        $response = (new EnsurePermittedLocationContext)->handle(
            $request,
            fn () => response('allowed')
        );

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_unpermitted_location_input_is_blocked(): void
    {
        $request = $this->requestForLocation('99');

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('No tienes permiso para acceder a esta sucursal.');

        (new EnsurePermittedLocationContext)->handle(
            $request,
            fn () => response('must not execute')
        );
    }

    public function test_all_locations_permission_bypasses_location_filter(): void
    {
        $request = Request::create('/reports', 'GET', ['location_id' => '99']);
        $request->setUserResolver(fn () => new PermittedLocationsUser('all'));

        $response = (new EnsurePermittedLocationContext)->handle(
            $request,
            fn () => response('allowed')
        );

        $this->assertSame('allowed', $response->getContent());
    }

    private function requestForLocation(string $locationId): Request
    {
        $request = Request::create('/reports', 'GET', ['location_id' => $locationId]);
        $request->setUserResolver(fn () => new PermittedLocationsUser([10, 20]));

        return $request;
    }
}

class PermittedLocationsUser extends GenericUser
{
    public function __construct(private readonly array|string $locations)
    {
        parent::__construct([
            'id' => 10,
            'business_id' => 5,
            'password' => '',
            'remember_token' => null,
        ]);
    }

    public function permitted_locations(): array|string
    {
        return $this->locations;
    }
}
