<?php

namespace Tests\Unit;

use App\Http\Middleware\EcomApi;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EcomApiMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists('\\Modules\\Ecommerce\\Entities\\EcomApiSetting')) {
            eval('namespace Modules\\Ecommerce\\Entities; class EcomApiSetting {}');
        }

        Schema::dropIfExists('ecom_api_settings');
        Schema::create('ecom_api_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id');
            $table->string('api_token');
        });

        DB::table('ecom_api_settings')->insert([
            ['business_id' => 1, 'api_token' => 'token-business-1'],
            ['business_id' => 2, 'api_token' => 'token-business-2'],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('ecom_api_settings');

        parent::tearDown();
    }

    private function handle(?string $token, ?int $userBusinessId): int
    {
        $request = Request::create('/api/ecom/products', 'GET');

        if ($token !== null) {
            $request->headers->set('API-TOKEN', $token);
        }

        if ($userBusinessId !== null) {
            $user = new User;
            $user->business_id = $userBusinessId;
            $request->setUserResolver(fn () => $user);
        }

        return (new EcomApi)->handle($request, fn () => response('ok'))->getStatusCode();
    }

    public function test_token_of_the_same_business_is_accepted(): void
    {
        $this->assertSame(200, $this->handle('token-business-1', 1));
    }

    public function test_token_of_another_business_is_rejected(): void
    {
        $this->assertSame(401, $this->handle('token-business-2', 1));
    }

    public function test_missing_or_unknown_token_is_rejected(): void
    {
        $this->assertSame(401, $this->handle(null, 1));
        $this->assertSame(401, $this->handle('', 1));
        $this->assertSame(401, $this->handle('does-not-exist', 1));
    }

    public function test_request_without_authenticated_user_is_rejected(): void
    {
        $this->assertSame(401, $this->handle('token-business-1', null));
    }
}
