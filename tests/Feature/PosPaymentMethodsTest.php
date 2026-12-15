<?php

namespace Tests\Feature;

use App\Utils\TransactionUtil;
use App\Utils\Util;
use Tests\TestCase;

class PosPaymentMethodsTest extends TestCase
{
    private function renderRow(array $payment = [], array $accounts = []): string
    {
        session(['currency' => ['decimal_separator' => '.', 'thousand_separator' => ',']]);

        return view('sale_pos.partials.payment_row', [
            'row_index' => 1,
            'removable' => true,
            'payment_line' => $payment + ['method' => 'cash', 'amount' => 10],
            'accounts' => $accounts,
            'payment_types' => (new Util)->payment_types(null, true),
        ])->render();
    }

    public function test_simple_checkout_retains_legacy_method_only_for_existing_payments(): void
    {
        $row = $this->renderRow();
        foreach (['cash', 'bank_transfer', 'yape_plin', 'advance'] as $method) {
            $this->assertStringContainsString('value="'.$method.'"', $row);
        }
        $this->assertStringNotContainsString('value="card"', $row);
        $this->assertStringNotContainsString('value="custom_pay_1"', $row);
        $this->assertStringContainsString('value="card" selected', $this->renderRow(['id' => 8, 'method' => 'card']));
        session(['business.pos_settings' => '{"show_all_payment_methods":1}']);
        $this->assertStringContainsString('value="cheque"', $this->renderRow());
    }

    public function test_transfer_uses_configured_accounts_or_bank_selector(): void
    {
        $payment = ['method' => 'bank_transfer', 'transaction_no' => '00123'];
        $row = $this->renderRow($payment);
        $this->assertStringContainsString('Banco de destino', $row);
        $this->assertStringContainsString('Interbank', $row);
        $this->assertStringContainsString('value="00123"', $row);
        $configured = $this->renderRow($payment, ['' => 'Ninguna', 8 => 'BCP Soles']);
        $this->assertStringContainsString('BCP Soles', $configured);
        $this->assertStringNotContainsString('Banco de destino', $configured);
    }

    public function test_switching_methods_ignores_operation_number_from_hidden_fields(): void
    {
        $fields = ['wallet_operation' => '0021', 'transfer_operation' => '0123'];
        $this->assertSame('0021', TransactionUtil::operationNumber(['method' => 'yape_plin'] + $fields));
        $this->assertSame('0123', TransactionUtil::operationNumber(['method' => 'bank_transfer'] + $fields));
        $this->assertNull(TransactionUtil::operationNumber(['method' => 'cash'] + $fields));
    }
}
