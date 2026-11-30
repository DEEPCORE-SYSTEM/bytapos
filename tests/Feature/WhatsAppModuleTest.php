<?php

namespace Tests\Feature;

use App\Utils\ModuleUtil;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;
use Modules\WhatsApp\Exceptions\RetryableSendException;
use Modules\WhatsApp\Jobs\ProcessInboundMessage;
use Modules\WhatsApp\Services\MessageInterpreter;
use Modules\WhatsApp\Services\QuoteBot;
use Tests\TestCase;

/**
 * Datos 100 % ficticios. La Graph API se simula con Http::fake: ninguna
 * prueba contacta a Meta ni a números reales.
 */
class WhatsAppModuleTest extends TestCase
{
    private const SECRET = 'test-app-secret';

    private const VERIFY = 'test-verify-token-123456';

    private const PHONE_ID = '100000000000001';

    private WhatsAppConnection $connection;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        $this->createPosTables();
        (require base_path('Modules/WhatsApp/Database/Migrations/2026_11_29_000001_create_whatsapp_tables.php'))->up();

        $module = Mockery::mock(ModuleUtil::class);
        $module->shouldReceive('isModuleInstalled')->andReturnUsing(fn ($name) => $name === 'WhatsApp');
        $module->shouldReceive('hasBusinessSubscriptionPermission')->andReturn(true);
        $this->app->instance(ModuleUtil::class, $module);

        $this->seedPos();

        $this->connection = WhatsAppConnection::create([
            'business_id' => 1,
            'location_id' => 10,
            'is_active' => true,
            'mode' => WhatsAppConnection::MODE_AUTOMATIC,
            'phone_number_id' => self::PHONE_ID,
            'waba_id' => '200000000000001',
            'api_version' => 'v24.0',
            'access_token' => 'test-token',
            'app_secret' => self::SECRET,
            'verify_token' => self::VERIFY,
            'webhook_key' => str_repeat('a', 48),
            'price_lists' => ['default', '1'], // grupo 2 (interno) NO autorizado
        ]);
    }

    // ---------------------------------------------------------------- webhook

    public function test_get_verification_returns_challenge_only_with_valid_token(): void
    {
        $url = '/api/whatsapp/webhook/'.$this->connection->webhook_key;

        $this->get($url.'?hub.mode=subscribe&hub.verify_token='.self::VERIFY.'&hub.challenge=1158201444')
            ->assertOk()->assertSee('1158201444');
        $this->get($url.'?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=1158201444')->assertForbidden();
        $this->get('/api/whatsapp/webhook/'.str_repeat('b', 48).'?hub.mode=subscribe&hub.verify_token='.self::VERIFY.'&hub.challenge=1')->assertForbidden();
    }

    public function test_post_with_invalid_signature_is_rejected_and_not_stored(): void
    {
        $payload = $this->payload('wamid.A1', 'precio martillo');

        $this->postRaw($payload, 'sha256=deadbeef')->assertForbidden();
        $this->postRaw($payload, null)->assertForbidden();
        // Firma calculada sobre otro cuerpo (p. ej. JSON re-serializado).
        $this->postRaw($payload, 'sha256='.hash_hmac('sha256', $payload.' ', self::SECRET))->assertForbidden();

        $this->assertSame(0, WhatsAppMessage::count());
    }

    public function test_signed_message_is_stored_once_and_queued_once(): void
    {
        config(['queue.default' => 'database']);
        Bus::fake();
        $payload = $this->payload('wamid.A1', 'precio martillo');

        $this->postRaw($payload)->assertOk()->assertSee('EVENT_RECEIVED');
        $this->postRaw($payload)->assertOk(); // reintento de Meta

        $this->assertSame(1, WhatsAppMessage::count());
        $this->assertDatabaseHas('whatsapp_messages', ['provider_message_id' => 'wamid.A1', 'status' => 'queued', 'business_id' => 1]);
        $this->assertDatabaseHas('whatsapp_conversations', ['wa_id' => '51900000001', 'contact_name' => 'Cliente Prueba', 'business_id' => 1]);
        Bus::assertDispatchedTimes(ProcessInboundMessage::class, 1);
    }

    public function test_events_for_another_number_or_waba_are_ignored(): void
    {
        Bus::fake();
        $this->postRaw($this->payload('wamid.X1', 'hola', phoneId: '999999999999999'))->assertOk();
        $this->postRaw($this->payload('wamid.X2', 'hola', wabaId: '999'))->assertOk();

        $this->assertSame(0, WhatsAppMessage::count());
        Bus::assertNothingDispatched();
    }

    public function test_status_updates_only_move_forward(): void
    {
        $conversation = $this->conversation();
        $out = WhatsAppMessage::create([
            'business_id' => 1, 'connection_id' => $this->connection->id, 'conversation_id' => $conversation->id,
            'direction' => 'out', 'sender' => 'bot', 'body' => 'x', 'status' => 'sent', 'provider_message_id' => 'wamid.OUT1',
        ]);

        $this->postRaw($this->statusPayload('wamid.OUT1', 'read'))->assertOk();
        $this->postRaw($this->statusPayload('wamid.OUT1', 'delivered'))->assertOk();

        $this->assertSame('read', $out->fresh()->status);
    }

    public function test_secrets_are_encrypted_at_rest_and_hidden(): void
    {
        $raw = DB::table('whatsapp_connections')->where('id', $this->connection->id)->first();

        $this->assertNotSame('test-token', $raw->access_token);
        $this->assertNotSame(self::SECRET, $raw->app_secret);
        $this->assertSame('test-token', $this->connection->fresh()->secret('access_token'));
        $this->assertArrayNotHasKey('access_token', $this->connection->fresh()->toArray());
    }

    // ------------------------------------------------------------ cotización

    public function test_bot_quotes_authorized_prices_with_conditions_and_hides_internal_lists(): void
    {
        $sent = $this->fakeGraph();
        $id = $this->inbound('wamid.Q1', '¿Cuánto cuesta el martillo?');

        app(QuoteBot::class)->handle($id);

        $body = $sent()[0]['text']['body'];
        $this->assertStringContainsString('Martillo de uña 16 oz', $body);
        $this->assertStringContainsString('S/ 25.00', $body);            // precio regular
        $this->assertStringContainsString('Mayorista: S/ 21.00', $body); // lista pública
        $this->assertStringContainsString('Desde 12 unidades', $body);   // condición del sistema
        $this->assertStringNotContainsString('19.00', $body);            // lista interna
        $this->assertStringNotContainsString('12.50', $body);            // costo
        $this->assertSame(self::PHONE_ID, explode('/', parse_url($sent()[0]['url'], PHP_URL_PATH))[2]);
        $this->assertSame('51900000001', $sent()[0]['to']);

        $this->assertDatabaseHas('whatsapp_messages', ['id' => $id, 'status' => 'processed']);
        $this->assertDatabaseHas('whatsapp_messages', ['direction' => 'out', 'sender' => 'bot', 'status' => 'sent', 'provider_message_id' => 'wamid.OUT.1']);
    }

    public function test_several_variants_are_listed_and_a_later_reference_quotes_one(): void
    {
        $sent = $this->fakeGraph();
        app(QuoteBot::class)->handle($this->inbound('wamid.V1', 'precio pintura latex'));

        $first = $sent()[0]['text']['body'];
        $this->assertStringContainsString('1. *Pintura Latex - Color Blanco*', $first);
        $this->assertStringContainsString('2. *Pintura Latex - Color Rojo*', $first);
        $this->assertStringContainsString('S/ 40.00', $first);
        $this->assertStringContainsString('S/ 42.00', $first);

        app(QuoteBot::class)->handle($this->inbound('wamid.V2', 'la 2'));
        $second = $sent()[1]['text']['body'];
        $this->assertStringContainsString('Pintura Latex - Color Rojo', $second);
        $this->assertStringNotContainsString('Blanco', $second);

        app(QuoteBot::class)->handle($this->inbound('wamid.V3', 'y el blanco?'));
        $this->assertStringContainsString('Color Blanco', $sent()[2]['text']['body']);
        $this->assertStringNotContainsString('Rojo', $sent()[2]['text']['body']);
    }

    public function test_active_location_discount_is_reported_with_its_end_date(): void
    {
        DB::table('discounts')->insert([
            'id' => 1, 'name' => 'Campaña', 'business_id' => 1, 'location_id' => 10, 'brand_id' => null, 'category_id' => 7,
            'priority' => 1, 'discount_type' => 'percentage', 'discount_amount' => 10, 'is_active' => 1, 'spg' => null,
            'starts_at' => now()->subDay(), 'ends_at' => '2099-12-31 23:59:00', 'created_at' => now(),
        ]);
        $sent = $this->fakeGraph();

        app(QuoteBot::class)->handle($this->inbound('wamid.D1', 'martillo'));

        $body = $sent()[0]['text']['body'];
        $this->assertStringContainsString('Descuento vigente 10%: S/ 22.50', $body);
        $this->assertStringContainsString('31/12/2099', $body);
    }

    public function test_products_of_other_business_or_location_are_never_quoted(): void
    {
        $sent = $this->fakeGraph();

        app(QuoteBot::class)->handle($this->inbound('wamid.I1', 'precio taladro'));  // solo en sucursal 11
        app(QuoteBot::class)->handle($this->inbound('wamid.I2', 'precio serrucho')); // otro negocio

        foreach ($sent() as $request) {
            $this->assertStringNotContainsString('Taladro', $request['text']['body']);
            $this->assertStringNotContainsString('Serrucho', $request['text']['body']);
        }
        // Dos intentos sin coincidencia: pasa al vendedor y pausa el bot.
        $conversation = WhatsAppConversation::first();
        $this->assertTrue($conversation->isManual());
        $this->assertTrue($conversation->needs_attention);
    }

    public function test_customer_can_ask_for_a_seller(): void
    {
        $sent = $this->fakeGraph();
        app(QuoteBot::class)->handle($this->inbound('wamid.H1', 'quiero hablar con un asesor'));

        $this->assertStringContainsString('vendedor', $sent()[0]['text']['body']);
        $this->assertTrue(WhatsAppConversation::first()->isManual());
    }

    // ------------------------------------------------------------ toma manual

    public function test_manual_takeover_with_pending_job_sends_nothing(): void
    {
        Http::fake();
        $id = $this->inbound('wamid.M1', 'precio martillo');
        // El vendedor toma el chat después de encolar y antes de que corra el trabajo.
        WhatsAppConversation::query()->update(['mode' => 'manual', 'assigned_user_id' => 5]);

        app(QuoteBot::class)->handle($id);

        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_messages', ['id' => $id, 'status' => 'skipped_manual']);
        $this->assertSame(0, WhatsAppMessage::where('direction', 'out')->count());
    }

    public function test_message_marked_skipped_by_takeover_is_never_processed(): void
    {
        Http::fake();
        $id = $this->inbound('wamid.M2', 'precio martillo');
        WhatsAppMessage::whereKey($id)->update(['status' => 'skipped_manual']); // efecto de "Tomar chat"
        WhatsAppConversation::query()->update(['mode' => 'bot']);               // y luego reactivación

        app(QuoteBot::class)->handle($id);

        Http::assertNothingSent();
    }

    public function test_connection_in_manual_mode_stores_but_does_not_queue(): void
    {
        Bus::fake();
        $this->connection->update(['mode' => 'manual']);

        $this->postRaw($this->payload('wamid.C1', 'precio martillo'))->assertOk();

        $this->assertDatabaseHas('whatsapp_messages', ['provider_message_id' => 'wamid.C1', 'status' => 'skipped_manual']);
        Bus::assertNothingDispatched();
    }

    public function test_meta_rate_limit_requeues_without_leaving_a_fake_sent_message(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 130429]], 429)]);
        $id = $this->inbound('wamid.R1', 'precio martillo');

        try {
            app(QuoteBot::class)->handle($id);
            $this->fail('Se esperaba un reintento.');
        } catch (RetryableSendException $e) {
        }

        $this->assertDatabaseHas('whatsapp_messages', ['id' => $id, 'status' => 'queued']);
        $this->assertSame(0, WhatsAppMessage::where('direction', 'out')->count());
    }

    // ------------------------------------------------------------ intérprete

    public function test_interpreter_rules(): void
    {
        $i = app(MessageInterpreter::class);
        $labels = ['Pintura - Blanco', 'Pintura - Rojo', 'Pintura - Azul'];

        $this->assertSame('greeting', $i->rules('Hola, buenas tardes')['intent']);
        $this->assertSame('handoff', $i->rules('¿Me pasas con una persona?')['intent']);
        $this->assertSame([1], $i->rules('la opción 2', $labels)['options']);
        $this->assertSame([2], $i->rules('el último', $labels)['options']);
        $this->assertSame([0], $i->rules('el primero', $labels)['options']);
        $this->assertNotSame('select', $i->rules('la 9', $labels)['intent']); // fuera de rango
        $this->assertSame(['cemento', '42.5kg'], $i->rules('precio del cemento 42.5kg?')['terms']);
    }

    // ---------------------------------------------------------------- apoyo

    private function fakeGraph(): \Closure
    {
        $counter = 0;
        Http::fake(['graph.facebook.com/*' => function () use (&$counter) {
            $counter++;

            return Http::response(['messages' => [['id' => 'wamid.OUT.'.$counter]]], 200);
        }]);

        return fn () => collect(Http::recorded())
            ->map(fn ($pair) => $pair[0])
            ->filter(fn (HttpRequest $r) => $r->hasHeader('Authorization', 'Bearer test-token'))
            ->map(fn (HttpRequest $r) => $r->data() + ['url' => $r->url()])
            ->values()->all();
    }

    private function conversation(): WhatsAppConversation
    {
        return WhatsAppConversation::firstOrCreate(
            ['connection_id' => $this->connection->id, 'wa_id' => '51900000001'],
            ['business_id' => 1, 'location_id' => 10, 'mode' => 'bot']
        );
    }

    private function inbound(string $wamid, string $text): int
    {
        return WhatsAppMessage::create([
            'business_id' => 1, 'connection_id' => $this->connection->id, 'conversation_id' => $this->conversation()->id,
            'direction' => 'in', 'sender' => 'customer', 'provider_message_id' => $wamid, 'type' => 'text',
            'body' => $text, 'status' => 'queued',
        ])->id;
    }

    private function payload(string $wamid, string $text, string $phoneId = self::PHONE_ID, string $wabaId = '200000000000001'): string
    {
        return json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => $wabaId, 'changes' => [['field' => 'messages', 'value' => [
            'messaging_product' => 'whatsapp',
            'metadata' => ['display_phone_number' => '51100000000', 'phone_number_id' => $phoneId],
            'contacts' => [['profile' => ['name' => 'Cliente Prueba'], 'wa_id' => '51900000001']],
            'messages' => [['from' => '51900000001', 'id' => $wamid, 'timestamp' => '1764400000', 'type' => 'text', 'text' => ['body' => $text]]],
        ]]]]]], JSON_UNESCAPED_UNICODE);
    }

    private function statusPayload(string $wamid, string $status): string
    {
        return json_encode(['object' => 'whatsapp_business_account', 'entry' => [['id' => '200000000000001', 'changes' => [['field' => 'messages', 'value' => [
            'metadata' => ['phone_number_id' => self::PHONE_ID],
            'statuses' => [['id' => $wamid, 'status' => $status, 'timestamp' => '1764400001', 'recipient_id' => '51900000001']],
        ]]]]]]);
    }

    private function postRaw(string $payload, ?string $signature = 'auto')
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($signature !== null) {
            $server['HTTP_X_HUB_SIGNATURE_256'] = $signature === 'auto' ? 'sha256='.hash_hmac('sha256', $payload, self::SECRET) : $signature;
        }

        return $this->call('POST', '/api/whatsapp/webhook/'.$this->connection->webhook_key, [], [], [], $server, $payload);
    }

    private function createPosTables(): void
    {
        Schema::create('currencies', function (Blueprint $t) {
            $t->increments('id'); $t->string('symbol'); $t->string('thousand_separator'); $t->string('decimal_separator');
        });
        Schema::create('business', function (Blueprint $t) {
            $t->increments('id'); $t->string('name'); $t->integer('currency_id'); $t->string('currency_symbol_placement')->default('before');
        });
        Schema::create('business_locations', function (Blueprint $t) {
            $t->increments('id'); $t->integer('business_id'); $t->string('name'); $t->boolean('is_active')->default(1); $t->integer('selling_price_group_id')->nullable();
        });
        Schema::create('selling_price_groups', function (Blueprint $t) {
            $t->increments('id'); $t->integer('business_id'); $t->string('name'); $t->text('description')->nullable();
            $t->boolean('is_active')->default(1); $t->softDeletes();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->increments('id'); $t->integer('business_id'); $t->string('name'); $t->string('sku'); $t->string('type');
            $t->integer('brand_id')->nullable(); $t->integer('category_id')->nullable(); $t->string('image')->nullable();
            $t->text('product_description')->nullable(); $t->boolean('is_inactive')->default(0); $t->boolean('not_for_selling')->default(0);
        });
        Schema::create('product_locations', function (Blueprint $t) {
            $t->integer('product_id'); $t->integer('location_id');
        });
        Schema::create('product_variations', function (Blueprint $t) {
            $t->increments('id'); $t->integer('product_id'); $t->string('name'); $t->boolean('is_dummy')->default(1);
        });
        Schema::create('variations', function (Blueprint $t) {
            $t->increments('id'); $t->integer('product_id'); $t->integer('product_variation_id'); $t->string('name'); $t->string('sub_sku')->nullable();
            $t->decimal('default_purchase_price', 22, 4)->nullable(); $t->decimal('sell_price_inc_tax', 22, 4)->nullable(); $t->softDeletes();
        });
        Schema::create('variation_group_prices', function (Blueprint $t) {
            $t->increments('id'); $t->integer('variation_id'); $t->integer('price_group_id'); $t->decimal('price_inc_tax', 22, 4);
        });
        Schema::create('discounts', function (Blueprint $t) {
            $t->increments('id'); $t->string('name'); $t->integer('business_id'); $t->integer('brand_id')->nullable(); $t->integer('category_id')->nullable();
            $t->integer('location_id')->nullable(); $t->integer('priority')->nullable(); $t->string('discount_type')->nullable();
            $t->decimal('discount_amount', 22, 4)->default(0); $t->dateTime('starts_at')->nullable(); $t->dateTime('ends_at')->nullable();
            $t->boolean('is_active')->default(1); $t->string('spg')->nullable(); $t->timestamps();
        });
        Schema::create('discount_variations', function (Blueprint $t) {
            $t->integer('discount_id'); $t->integer('variation_id');
        });
    }

    private function seedPos(): void
    {
        DB::table('currencies')->insert(['id' => 1, 'symbol' => 'S/', 'thousand_separator' => ',', 'decimal_separator' => '.']);
        DB::table('business')->insert([['id' => 1, 'name' => 'Ferretería Demo', 'currency_id' => 1], ['id' => 2, 'name' => 'Otro Negocio', 'currency_id' => 1]]);
        DB::table('business_locations')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Sucursal Centro', 'selling_price_group_id' => null],
            ['id' => 11, 'business_id' => 1, 'name' => 'Sucursal Norte', 'selling_price_group_id' => null],
            ['id' => 20, 'business_id' => 2, 'name' => 'Ajena', 'selling_price_group_id' => null],
        ]);
        DB::table('selling_price_groups')->insert([
            ['id' => 1, 'business_id' => 1, 'name' => 'Mayorista', 'description' => 'Desde 12 unidades', 'is_active' => 1],
            ['id' => 2, 'business_id' => 1, 'name' => 'Interno', 'description' => 'Solo personal', 'is_active' => 1],
        ]);

        // Producto simple en la sucursal 10.
        $this->product(1, 1, 'Martillo de uña 16 oz', 'MAR-16', 'single', [10], [['DUMMY', 25.00, 12.50, [1 => 21.00, 2 => 19.00]]], categoryId: 7);
        // Producto variable con dos colores en la sucursal 10.
        $this->product(2, 1, 'Pintura Latex', 'PIN-LAT', 'variable', [10], [['Blanco', 40.00, 20.00, []], ['Rojo', 42.00, 21.00, []]], pvName: 'Color', dummy: false);
        // Solo en otra sucursal del mismo negocio.
        $this->product(3, 1, 'Taladro percutor', 'TAL-1', 'single', [11], [['DUMMY', 300.00, 150.00, []]]);
        // De otro negocio.
        $this->product(4, 2, 'Serrucho', 'SER-1', 'single', [20], [['DUMMY', 30.00, 10.00, []]]);
    }

    private function product(int $id, int $businessId, string $name, string $sku, string $type, array $locations, array $variations, ?int $categoryId = null, string $pvName = 'DUMMY', bool $dummy = true): void
    {
        DB::table('products')->insert(['id' => $id, 'business_id' => $businessId, 'name' => $name, 'sku' => $sku, 'type' => $type, 'category_id' => $categoryId]);
        foreach ($locations as $location) {
            DB::table('product_locations')->insert(['product_id' => $id, 'location_id' => $location]);
        }
        DB::table('product_variations')->insert(['id' => $id, 'product_id' => $id, 'name' => $pvName, 'is_dummy' => $dummy]);
        foreach ($variations as $index => [$vName, $price, $cost, $groups]) {
            $variationId = $id * 100 + $index;
            DB::table('variations')->insert([
                'id' => $variationId, 'product_id' => $id, 'product_variation_id' => $id, 'name' => $vName,
                'sub_sku' => $sku.'-'.$index, 'sell_price_inc_tax' => $price, 'default_purchase_price' => $cost,
            ]);
            foreach ($groups as $groupId => $groupPrice) {
                DB::table('variation_group_prices')->insert(['variation_id' => $variationId, 'price_group_id' => $groupId, 'price_inc_tax' => $groupPrice]);
            }
        }
    }
}
