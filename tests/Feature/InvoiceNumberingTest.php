<?php

namespace Tests\Feature;

use App\Models\InvoiceScheme;
use App\Utils\TransactionUtil;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvoiceNumberingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Dedicated in-memory connection: never migrate or clear application data.
        config(['database.connections.numbering_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('numbering_test');
        Schema::create('invoice_schemes', function (Blueprint $table) {
            $table->id();
            $table->integer('business_id');
            $table->string('scheme_type')->default('blank');
            $table->string('prefix')->default('F-');
            $table->integer('start_number')->default(10);
            $table->integer('invoice_count')->default(0);
            $table->integer('total_digits')->default(4);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
        Schema::create('business_locations', function (Blueprint $table) {
            $table->id();
            $table->integer('business_id');
            $table->integer('invoice_scheme_id')->nullable();
        });
        config(['constants.invoice_scheme_separator' => '/']);
    }

    protected function tearDown(): void
    {
        DB::purge('numbering_test');
        parent::tearDown();
    }

    public function test_explicit_scheme_formats_and_increments_numbers(): void
    {
        $scheme = InvoiceScheme::create(['business_id' => 1]);
        $util = new TransactionUtil;
        $this->assertSame('F-0010', $util->getInvoiceNumber(1, 'final', null, $scheme->id));
        $this->assertSame('F-0011', $util->getInvoiceNumber(1, 'final', null, $scheme->id));
        $this->assertSame(2, $scheme->fresh()->invoice_count);
    }

    public function test_location_scheme_takes_precedence_over_business_default(): void
    {
        $default = InvoiceScheme::create(['business_id' => 1, 'is_default' => 1]);
        $local = InvoiceScheme::create(['business_id' => 1, 'prefix' => 'L-', 'scheme_type' => 'year']);
        DB::table('business_locations')->insert(['id' => 7, 'business_id' => 1, 'invoice_scheme_id' => $local->id]);
        $this->assertSame('L-'.date('Y').'/0010', (new TransactionUtil)->getInvoiceNumber(1, 'final', 7));
        $this->assertSame(0, $default->fresh()->invoice_count);
        $this->assertSame(1, $local->fresh()->invoice_count);
    }

    public function test_missing_location_uses_only_current_business_default(): void
    {
        $other = InvoiceScheme::create(['business_id' => 2, 'is_default' => 1]);
        InvoiceScheme::create(['business_id' => 1, 'is_default' => 1, 'prefix' => 'OWN-']);
        $this->assertSame('OWN-0010', (new TransactionUtil)->getInvoiceNumber(1, 'final', null));
        $this->assertSame(0, $other->fresh()->invoice_count);
    }

    public function test_other_business_scheme_is_rejected_without_incrementing(): void
    {
        $other = InvoiceScheme::create(['business_id' => 2]);
        try {
            (new TransactionUtil)->getInvoiceNumber(1, 'final', null, $other->id);
            $this->fail('Expected a business-scoped lookup failure.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(0, $other->fresh()->invoice_count);
        }
    }

    public function test_outer_transaction_rollback_restores_counter(): void
    {
        $scheme = InvoiceScheme::create(['business_id' => 1]);
        DB::beginTransaction();
        (new TransactionUtil)->getInvoiceNumber(1, 'final', null, $scheme->id);
        DB::rollBack();
        $this->assertSame(0, $scheme->fresh()->invoice_count);
    }
}
