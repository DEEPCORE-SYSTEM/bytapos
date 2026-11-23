<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureAuthenticatedBusinessContext;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class EnsureAuthenticatedBusinessContextTest extends TestCase
{
    public function test_matching_authenticated_business_context_is_allowed(): void
    {
        $request = $this->requestWithContext(10, 20, 10, 20);

        $response = (new EnsureAuthenticatedBusinessContext)->handle(
            $request,
            fn () => response('allowed')
        );

        $this->assertSame('allowed', $response->getContent());
    }

    public function test_mismatched_business_context_is_blocked_and_cleared(): void
    {
        $request = $this->requestWithContext(10, 20, 10, 99);

        try {
            (new EnsureAuthenticatedBusinessContext)->handle(
                $request,
                fn () => response('must not execute')
            );
            $this->fail('A mismatched business context was not blocked.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertFalse($request->session()->has('user'));
        $this->assertFalse($request->session()->has('business'));
        $this->assertFalse($request->session()->has('currency'));
        $this->assertFalse($request->session()->has('financial_year'));
    }

    private function requestWithContext(
        int $authenticatedUserId,
        int $authenticatedBusinessId,
        int $sessionUserId,
        int $sessionBusinessId
    ): Request {
        $request = Request::create('/protected', 'GET');
        $session = new Store('security-test', new ArraySessionHandler(120));
        $session->start();
        $session->put('user', [
            'id' => $sessionUserId,
            'business_id' => $sessionBusinessId,
        ]);
        $session->put('business', ['id' => $sessionBusinessId]);
        $session->put('currency', ['id' => 1]);
        $session->put('financial_year', ['start' => '2026-01-01']);

        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => new GenericUser([
            'id' => $authenticatedUserId,
            'business_id' => $authenticatedBusinessId,
            'password' => '',
            'remember_token' => null,
        ]));

        return $request;
    }
}
