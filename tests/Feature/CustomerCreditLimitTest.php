<?php

namespace Tests\Feature;

use App\Utils\TransactionUtil;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Un cliente sin límite de crédito definido no puede quedar debiendo
 * (antes "vacío" significaba crédito ilimitado).
 */
class CustomerCreditLimitTest extends TestCase
{
    private TransactionUtil $util;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('contacts', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('business_id')->default(1);
            $t->decimal('credit_limit', 22, 4)->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('transactions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('contact_id');
            $t->string('type');
            $t->decimal('final_total', 22, 4);
        });
        Schema::create('transaction_payments', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('transaction_id');
            $t->decimal('amount', 22, 4);
            $t->boolean('is_return')->default(0);
        });
        DB::table('contacts')->insert([
            ['id' => 1, 'credit_limit' => null],
            ['id' => 2, 'credit_limit' => 0],
            ['id' => 3, 'credit_limit' => 500],
        ]);
        // La consulta usa IF() de MySQL; SQLite (pruebas) no la trae.
        DB::connection()->getPdo()->sqliteCreateFunction('IF', fn ($cond, $a, $b) => $cond ? $a : $b, 3);
        $this->util = app(TransactionUtil::class);
    }

    private function check(int $contact, float $total, float $paid)
    {
        return $this->util->isCustomerCreditLimitExeeded([
            'status' => 'final',
            'contact_id' => $contact,
            'final_total' => $total,
            'payment' => [['amount' => $paid]],
        ], null, false);
    }

    public function test_empty_limit_means_no_credit(): void
    {
        $this->assertNotFalse($this->check(1, 100, 40), 'Sin límite no debe permitir saldo pendiente');
    }

    public function test_zero_limit_means_no_credit(): void
    {
        $this->assertNotFalse($this->check(2, 100, 40));
    }

    public function test_full_payment_is_always_allowed(): void
    {
        $this->assertFalse($this->check(1, 100, 100));
        $this->assertFalse($this->check(2, 100, 100));
    }

    public function test_limit_allows_debt_up_to_the_limit(): void
    {
        $this->assertFalse($this->check(3, 300, 0), 'Debe 300 de 500: permitido');
        DB::table('transactions')->insert(['id' => 1, 'contact_id' => 3, 'type' => 'sell', 'final_total' => 400]);
        $this->assertNotFalse($this->check(3, 300, 0), 'Debería 700 de 500: rechazado');
    }
}
