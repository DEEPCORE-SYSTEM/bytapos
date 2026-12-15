<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductEquivalenceController;
use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductEquivalenceService;
use App\Utils\ProductUtil;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductEquivalenceTest extends TestCase
{
    private ProductEquivalenceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('business', function (Blueprint $t) { $t->increments('id'); $t->text('common_settings')->nullable(); $t->timestamps(); });
        Schema::create('products', function (Blueprint $t) {
            $t->increments('id'); $t->unsignedInteger('business_id'); $t->string('name'); $t->string('sku');
            $t->string('type')->default('single'); $t->integer('unit_id')->default(1); $t->boolean('is_inactive')->default(false);
            $t->boolean('not_for_selling')->default(false); $t->boolean('enable_stock')->default(true); $t->timestamps();
        });
        (require database_path('migrations/2026_12_15_000001_create_product_equivalence_groups.php'))->up();
        Business::create(['common_settings' => ['enable_product_equivalences' => 1]]);
        Business::create(['common_settings' => ['enable_product_equivalences' => 1]]);
        $this->service = app(ProductEquivalenceService::class);
    }

    private function product(string $sku, int $business = 1): Product
    {
        return Product::create(['business_id' => $business, 'name' => 'Pantalla '.$sku, 'sku' => $sku]);
    }

    public function test_merges_entire_groups_without_changing_product_identity(): void
    {
        $a = $this->product('A'); $b = $this->product('B'); $c = $this->product('C'); $d = $this->product('D');
        $this->service->update($a, [$b->id]);
        $this->service->update($c, [$d->id]);
        $this->service->update($b, [$c->id, $c->id]);
        foreach ([$a, $b, $c, $d] as $p) {
            $this->assertCount(4, $this->service->members(1, $p->id));
            $this->assertSame($p->sku, $p->fresh()->sku);
        }
        $this->assertSame(1, DB::table('product_equivalence_groups')->count());
        $this->assertSame(4, DB::table('product_equivalence_members')->count());
    }

    public function test_search_badge_counts_only_registered_group_and_respects_feature_switch(): void
    {
        $a = $this->product('A04'); $b = $this->product('B'); $c = $this->product('C');
        $unlinked = $this->product('A04E'); $foreign = $this->product('Foreign', 2);
        $this->service->update($a, [$b->id, $c->id]);
        $results = collect([$a, $b, $unlinked, $foreign])->map(fn ($p) => (object) ['product_id' => $p->id]);
        $this->service->annotateSearchResults(1, $results);
        $this->assertSame(2, $results[0]->equivalence_count);
        $this->assertSame($results[0]->equivalence_group_id, $results[1]->equivalence_group_id);
        $this->assertSame(0, $results[2]->equivalence_count);
        $this->assertNull($results[2]->equivalence_group_id);
        $this->assertSame(0, $results[3]->equivalence_count);
        Business::find(1)->update(['common_settings' => []]);
        $disabled = collect([(object) ['product_id' => $a->id]]);
        $this->service->annotateSearchResults(1, $disabled);
        $this->assertFalse(property_exists($disabled[0], 'equivalence_count'));
    }

    public function test_detach_preserves_other_members_and_cleans_singletons(): void
    {
        $a = $this->product('A'); $b = $this->product('B'); $c = $this->product('C');
        $this->service->update($a, [$b->id, $c->id]);
        $this->service->update($b, [], true);
        $this->assertCount(1, $this->service->members(1, $b->id));
        $this->assertCount(2, $this->service->members(1, $a->id));
        $this->service->update($a, [], true);
        $this->assertSame(0, DB::table('product_equivalence_members')->count());
        $this->assertSame(0, DB::table('product_equivalence_groups')->count());
    }

    public function test_cross_tenant_merge_is_rejected_atomically(): void
    {
        $a = $this->product('A'); $b = $this->product('B', 2);
        try { $this->service->update($a, [$b->id]); $this->fail('Expected rejection'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('equivalence_targets', $e->errors()); }
        $this->assertSame(0, DB::table('product_equivalence_groups')->count());
    }

    public function test_self_reference_is_rejected(): void
    {
        $a = $this->product('A');
        $this->expectException(ValidationException::class);
        $this->service->update($a, [$a->id]);
    }

    public function test_disabling_retains_groups_and_blocks_changes(): void
    {
        $a = $this->product('A'); $b = $this->product('B');
        $this->service->update($a, [$b->id]);
        Business::find(1)->update(['common_settings' => ['enable_product_equivalences' => 0]]);
        $this->assertFalse($this->service->enabled(1));
        try { $this->service->update($a, [], true); $this->fail('Expected rejection'); }
        catch (ValidationException $e) { $this->assertCount(2, $this->service->members(1, $a->id)); }
        Business::find(1)->update(['common_settings' => ['enable_product_equivalences' => 1]]);
        $this->assertCount(2, $this->service->members(1, $b->id));
    }

    private function request(array $parameters = [], bool $allowed = true): Request
    {
        $user = \Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('can')->andReturn($allowed);
        $user->shouldReceive('permitted_locations')->andReturn('all');
        $user->forceFill(['id' => 1, 'business_id' => 1]);
        Auth::setUser($user);
        Gate::before(fn () => true);
        $request = Request::create('/product-equivalences', 'GET', $parameters);
        session(['user.business_id' => 1]);
        $request->setLaravelSession(app('session')->driver());
        $request->setUserResolver(fn () => $user);
        return $request;
    }

    public function test_api_rejects_other_tenant_product_and_disabled_feature(): void
    {
        $foreign = $this->product('Foreign', 2);
        $controller = new ProductEquivalenceController;
        try { $controller->show($this->request(), $this->service, $foreign->id); $this->fail('Expected 404'); }
        catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) { $this->assertTrue(true); }
        Business::find(1)->update(['common_settings' => []]);
        try { $controller->search($this->request(['term' => 'A']), $this->service); $this->fail('Expected 403'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
    }

    public function test_api_requires_permissions_and_search_is_tenant_scoped(): void
    {
        $this->product('A04'); $this->product('A04-foreign', 2);
        $controller = new ProductEquivalenceController;
        $data = $controller->search($this->request(['term' => 'A04']), $this->service)->getData(true);
        $this->assertCount(1, $data['results']);
        $this->assertStringNotContainsString('foreign', $data['results'][0]['text']);
        try { $controller->search($this->request(['term' => 'A04'], false), $this->service); $this->fail('Expected 403'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
    }

    public function test_alternatives_use_explicit_group_current_location_and_price_group(): void
    {
        Schema::create('business_locations', function (Blueprint $t) { $t->increments('id'); $t->integer('business_id'); $t->integer('selling_price_group_id'); });
        Schema::create('selling_price_groups', function (Blueprint $t) { $t->increments('id'); $t->integer('business_id'); $t->string('name'); $t->boolean('is_active')->default(true); $t->softDeletes(); });
        Schema::create('units', function (Blueprint $t) { $t->increments('id'); $t->string('short_name'); });
        Schema::create('variations', function (Blueprint $t) { $t->increments('id'); $t->integer('product_id'); $t->string('name'); $t->string('sub_sku'); $t->decimal('sell_price_inc_tax'); $t->softDeletes(); });
        Schema::create('variation_location_details', function (Blueprint $t) { $t->increments('id'); $t->integer('variation_id'); $t->integer('location_id'); $t->decimal('qty_available'); });
        Schema::create('variation_group_prices', function (Blueprint $t) { $t->increments('id'); $t->integer('variation_id'); $t->integer('price_group_id'); $t->decimal('price_inc_tax'); });
        Schema::create('product_locations', function (Blueprint $t) { $t->integer('product_id'); $t->integer('location_id'); });
        DB::table('business_locations')->insert([['id'=>1,'business_id'=>1,'selling_price_group_id'=>1], ['id'=>2,'business_id'=>1,'selling_price_group_id'=>2], ['id'=>3,'business_id'=>2,'selling_price_group_id'=>3]]);
        DB::table('selling_price_groups')->insert([['id'=>1,'business_id'=>1,'name'=>'Lima'],['id'=>2,'business_id'=>1,'name'=>'Satipo'],['id'=>3,'business_id'=>2,'name'=>'Foreign']]);
        DB::table('units')->insert(['id'=>1,'short_name'=>'UND']);
        $a = $this->product('A04'); $b = $this->product('B'); $unlinked = $this->product('A04E');
        $this->service->update($a, [$b->id]);
        foreach ([$a, $b, $unlinked] as $p) {
            DB::table('variations')->insert(['id'=>$p->id,'product_id'=>$p->id,'name'=>'DUMMY','sub_sku'=>$p->sku,'sell_price_inc_tax'=>50]);
            foreach ([1,2] as $location) {
                DB::table('product_locations')->insert(['product_id'=>$p->id,'location_id'=>$location]);
                DB::table('variation_location_details')->insert(['variation_id'=>$p->id,'location_id'=>$location,'qty_available'=>$location*10]);
                DB::table('variation_group_prices')->insert(['variation_id'=>$p->id,'price_group_id'=>$location,'price_inc_tax'=>$location*75]);
            }
        }
        $controller = new ProductEquivalenceController;
        foreach ([1,2] as $location) {
            $data = $controller->alternatives($this->request(['location_id'=>$location]), $this->service, app(ProductUtil::class), $a->id)->getData(true);
            $this->assertCount(2, $data['items']);
            $this->assertNotContains($unlinked->id, array_column($data['items'], 'product_id'));
            $this->assertEquals($location*75, $data['items'][0]['selling_price']);
            $this->assertEquals($location*10, $data['items'][0]['qty_available']);
        }
        try { $controller->alternatives($this->request(['location_id'=>3]), $this->service, app(ProductUtil::class), $a->id); $this->fail('Expected 404'); }
        catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) { $this->assertTrue(true); }
        try { $controller->alternatives($this->request(['location_id'=>1, 'price_group'=>3]), $this->service, app(ProductUtil::class), $a->id); $this->fail('Expected 403'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
    }
}
