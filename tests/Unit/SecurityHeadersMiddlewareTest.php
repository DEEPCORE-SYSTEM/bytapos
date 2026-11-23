<?php

namespace Tests\Unit;

use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Http\Request;
use Tests\TestCase;

class SecurityHeadersMiddlewareTest extends TestCase
{
    public function test_security_headers_and_enforced_csp_are_added(): void
    {
        config()->set('security.security_headers.enabled', true);
        config()->set('security.security_headers.csp_enabled', true);
        config()->set('security.security_headers.csp_report_only', false);
        config()->set('security.security_headers.hsts_enabled', true);

        $request = Request::create('https://example.test/security-check', 'GET');
        $response = (new SecurityHeadersMiddleware)->handle(
            $request,
            fn () => response('ok')
        );

        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('0', $response->headers->get('X-XSS-Protection'));
        $this->assertSame('none', $response->headers->get('X-Permitted-Cross-Domain-Policies'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertSame('geolocation=(), microphone=(), camera=(self)', $response->headers->get('Permissions-Policy'));
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
        $this->assertNull($response->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertSame('max-age=31536000; includeSubDomains', $response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_is_not_sent_over_plain_http(): void
    {
        config()->set('security.security_headers.enabled', true);
        config()->set('security.security_headers.hsts_enabled', true);

        $request = Request::create('http://example.test/security-check', 'GET');
        $response = (new SecurityHeadersMiddleware)->handle(
            $request,
            fn () => response('ok')
        );

        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }
}
