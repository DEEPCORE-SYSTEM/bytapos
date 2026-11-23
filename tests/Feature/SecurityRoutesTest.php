<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityRoutesTest extends TestCase
{
    #[DataProvider('customerProtectedRoutes')]
    public function test_customer_data_routes_require_the_customer_guard(string $routeName): void
    {
        $route = Route::getRoutes()->getByName($routeName);

        $this->assertNotNull($route, "Missing route: {$routeName}");
        $this->assertContains('customer.auth', $route->gatherMiddleware());
    }

    public static function customerProtectedRoutes(): array
    {
        return [
            ['ecommerce.storefront.account'],
            ['ecommerce.storefront.logout'],
            ['ecommerce.checkout'],
            ['ecommerce.quote.continue'],
            ['ecommerce.order.success'],
            ['ecommerce.order.payment-proof.store'],
            ['ecommerce.order.payment-proof.download'],
            ['ecommerce.storefront.ai.history'],
            ['ecommerce.storefront.ai.new-conversation'],
        ];
    }

    public function test_public_document_routes_require_a_64_character_token_and_rate_limit(): void
    {
        foreach (['show_invoice', 'show_quote', 'invoice_payment'] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route);
            $this->assertSame('[A-Za-z0-9]{64}', $route->wheres['token'] ?? null);
            $this->assertContains('throttle:30,1', $route->gatherMiddleware());
        }
    }

    public function test_public_repair_lookup_is_csrf_protected_and_rate_limited(): void
    {
        $route = Route::getRoutes()->getByName('post-repair-status');
        $middleware = $route->gatherMiddleware();

        $this->assertContains('web', $middleware);
        $this->assertContains('throttle:5,1', $middleware);
    }

    public function test_customer_password_reset_token_is_constrained_and_rate_limited(): void
    {
        $route = Route::getRoutes()->getByName('ecommerce.storefront.password.reset');

        $this->assertNotNull($route);
        $this->assertSame('[A-Za-z0-9]{64}', $route->wheres['token'] ?? null);
        $this->assertContains('throttle:20,1', $route->gatherMiddleware());
    }

    #[DataProvider('rateLimitedPublicMutationRoutes')]
    public function test_public_mutations_are_rate_limited(string $routeName, string $throttle): void
    {
        $route = Route::getRoutes()->getByName($routeName);

        $this->assertNotNull($route, "Missing route: {$routeName}");
        $this->assertContains($throttle, $route->gatherMiddleware());
    }

    public static function rateLimitedPublicMutationRoutes(): array
    {
        return [
            ['business.postRegister', 'throttle:5,1'],
            ['ecommerce.cart.add', 'throttle:60,1'],
            ['ecommerce.cart.update', 'throttle:60,1'],
            ['ecommerce.cart.remove', 'throttle:60,1'],
            ['ecommerce.quote.request', 'throttle:10,1'],
            ['ecommerce.storefront.login.submit', 'throttle:5,1'],
            ['ecommerce.storefront.register.submit', 'throttle:5,1'],
            ['ecommerce.storefront.password.email', 'throttle:5,1'],
            ['ecommerce.storefront.password.update', 'throttle:5,1'],
        ];
    }

    public function test_queue_management_is_restricted_to_superadministrators(): void
    {
        $route = Route::getRoutes()->getByName('queue.dashboard');

        $this->assertNotNull($route);
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('superadmin', $route->gatherMiddleware());
    }

    #[DataProvider('stateChangingRoutes')]
    public function test_state_changes_do_not_accept_get_requests(string $uri, string $method): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => $route->uri() === $uri && in_array($method, $route->methods(), true));

        $this->assertNotNull($route, "Missing {$method} route: {$uri}");
        $this->assertNotContains('GET', $route->methods(), "State-changing route accepts GET: {$uri}");
        $this->assertContains('web', $route->gatherMiddleware(), "CSRF web middleware missing: {$uri}");
    }

    public static function stateChangingRoutes(): array
    {
        return [
            ['delete-media/{media_id}', 'DELETE'],
            ['stock-adjustments/remove-expired-stock/{purchase_line_id}', 'DELETE'],
            ['contacts/update-status/{id}', 'PATCH'],
            ['products/activate/{id}', 'PATCH'],
            ['toggle-subscription/{id}', 'PATCH'],
            ['business-location/activate-deactivate/{location_id}', 'PATCH'],
            ['discount/activate/{id}', 'PATCH'],
            ['account/activate/{id}', 'PATCH'],
            ['repair/delete-media/{id}', 'DELETE'],
            ['repair/job-sheet/delete/{id}/image', 'DELETE'],
            ['superadmin/business/{id}/destroy', 'DELETE'],
            ['superadmin/packages/{id}/destroy', 'DELETE'],
            ['sells/convert-to-draft/{id}', 'PATCH'],
            ['sells/convert-to-proforma/{id}', 'PATCH'],
            ['revert-sale-import/{batch}', 'DELETE'],
            ['barcodes/set_default/{id}', 'PATCH'],
            ['invoice-schemes/set_default/{id}', 'PATCH'],
            ['modules/kitchen/mark-as-cooked/{id}', 'PATCH'],
            ['modules/orders/mark-as-served/{id}', 'PATCH'],
            ['modules/orders/mark-line-order-as-served/{id}', 'PATCH'],
        ];
    }

    #[DataProvider('businessSensitiveRoutes')]
    public function test_business_sensitive_routes_require_authentication(string $uri, string $method): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) => $route->uri() === $uri && in_array($method, $route->methods(), true));

        $this->assertNotNull($route, "Missing {$method} route: {$uri}");
        $this->assertContains('auth', $route->gatherMiddleware(), "Authentication missing: {$uri}");
        $this->assertContains('web', $route->gatherMiddleware(), "Session and CSRF middleware missing: {$uri}");
    }

    public static function businessSensitiveRoutes(): array
    {
        return [
            ['purchases', 'GET'],
            ['purchases/{purchase}', 'PUT'],
            ['sells', 'GET'],
            ['pos', 'POST'],
            ['reports/profit-loss', 'GET'],
            ['reports/stock-report', 'GET'],
            ['stock-adjustments', 'POST'],
            ['stock-transfers', 'POST'],
            ['business-location/{business_location}/edit', 'GET'],
            ['payments/{payment}', 'DELETE'],
        ];
    }
}
