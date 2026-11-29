<?php

namespace App\Services\Audit;

use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/** Textos del Registro de actividad para las entradas automáticas (log_name "audit"). */
class AuditPresenter
{
    /** Tipos para el filtro del reporte => clases. */
    public const FILTERS = [
        'audit_product' => [\App\Models\Product::class, \App\Models\Variation::class, \App\Models\VariationGroupPrice::class],
        'audit_payment' => [\App\Models\TransactionPayment::class],
        'audit_cash_register' => [\App\Models\CashRegister::class],
        'audit_catalog' => [\App\Models\Category::class, \App\Models\Brands::class, \App\Models\Unit::class, \App\Models\Warranty::class, \App\Models\SellingPriceGroup::class, \App\Models\Discount::class, \App\Models\TaxRate::class],
        'audit_settings' => [\App\Models\Business::class, \App\Models\BusinessLocation::class, \App\Models\InvoiceScheme::class, \App\Models\InvoiceLayout::class, \App\Models\ExpenseCategory::class, \App\Models\TypesOfService::class, \Spatie\Permission\Models\Role::class, \App\Models\CustomerGroup::class],
        'audit_accounts' => [\App\Models\Account::class, \App\Models\AccountTransaction::class],
        'audit_ecommerce' => ['Modules\\Ecommerce\\Entities\\EcommerceOrder'],
    ];

    private const NAMES = [
        \App\Models\Transaction::class => ['Transacción', 'Transaction'],
        \App\Models\TransactionPayment::class => ['Pago', 'Payment'],
        \App\Models\CashRegister::class => ['Caja', 'Cash register'],
        \App\Models\Product::class => ['Producto', 'Product'],
        \App\Models\Variation::class => ['Variación / precio', 'Variation / price'],
        \App\Models\VariationGroupPrice::class => ['Precio por grupo', 'Group price'],
        \App\Models\Category::class => ['Categoría', 'Category'],
        \App\Models\Brands::class => ['Marca', 'Brand'],
        \App\Models\Unit::class => ['Unidad', 'Unit'],
        \App\Models\Warranty::class => ['Garantía', 'Warranty'],
        \App\Models\SellingPriceGroup::class => ['Grupo de precios', 'Price group'],
        \App\Models\Discount::class => ['Descuento', 'Discount'],
        \App\Models\TaxRate::class => ['Impuesto', 'Tax rate'],
        \App\Models\Contact::class => ['Contacto', 'Contact'],
        \App\Models\CustomerGroup::class => ['Grupo de clientes', 'Customer group'],
        \App\Models\User::class => ['Usuario', 'User'],
        \Spatie\Permission\Models\Role::class => ['Rol', 'Role'],
        \App\Models\Business::class => ['Configuración de empresa', 'Business settings'],
        \App\Models\BusinessLocation::class => ['Ubicación', 'Location'],
        \App\Models\InvoiceScheme::class => ['Serie de comprobantes', 'Invoice scheme'],
        \App\Models\InvoiceLayout::class => ['Diseño de comprobante', 'Invoice layout'],
        \App\Models\ExpenseCategory::class => ['Categoría de gasto', 'Expense category'],
        \App\Models\TypesOfService::class => ['Tipo de servicio', 'Service type'],
        \App\Models\Account::class => ['Cuenta', 'Account'],
        \App\Models\AccountTransaction::class => ['Movimiento de cuenta', 'Account transaction'],
        'Modules\\Ecommerce\\Entities\\EcommerceOrder' => ['Pedido web', 'Online order'],
    ];

    public static function filterLabels(): array
    {
        $es = self::spanish();

        return [
            'audit_product' => $es ? 'Productos y precios' : 'Products and prices',
            'audit_payment' => $es ? 'Pagos' : 'Payments',
            'audit_cash_register' => $es ? 'Caja' : 'Cash register',
            'audit_catalog' => $es ? 'Catálogo (categorías, marcas, impuestos…)' : 'Catalog (categories, brands, taxes…)',
            'audit_settings' => $es ? 'Configuración, roles y ubicaciones' : 'Settings, roles and locations',
            'audit_accounts' => $es ? 'Cuentas' : 'Accounts',
            'audit_ecommerce' => $es ? 'Pedidos web' : 'Online orders',
        ];
    }

    public static function subjectLabel(Activity $row): string
    {
        $names = self::NAMES[$row->subject_type] ?? [class_basename((string) $row->subject_type), class_basename((string) $row->subject_type)];
        $label = $names[self::spanish() ? 0 : 1];

        if ($row->subject_type === \App\Models\Transaction::class && ! empty($row->subject->type)) {
            $label .= ' ('.str_replace('_', ' ', $row->subject->type).')';
        }

        return $label;
    }

    /** Detalle: identificador, cambios campo por campo, cliente web e IP. */
    public static function noteHtml(Activity $row): string
    {
        $es = self::spanish();
        $html = '';
        $label = $row->getExtraProperty('label');
        if ($label) {
            $html .= '<strong>'.e($label).'</strong> <span class="text-muted">#'.e($row->subject_id).'</span><br>';
        }

        $new = (array) ($row->getExtraProperty('attributes') ?? []);
        $old = (array) ($row->getExtraProperty('old') ?? []);
        $lines = [];

        if ($row->description === 'updated') {
            foreach ($new as $field => $value) {
                $lines[] = '<code>'.e($field).'</code>: '.self::value($old[$field] ?? null).' → '.self::value($value);
            }
        } else {
            foreach (array_slice($row->description === 'deleted' ? $old : $new, 0, 8, true) as $field => $value) {
                $lines[] = '<code>'.e($field).'</code>: '.self::value($value);
            }
        }

        if ($lines) {
            $html .= '<small>'.implode('<br>', $lines).'</small><br>';
        }
        if ($customer = $row->getExtraProperty('customer')) {
            $html .= '<small>'.e($customer).'</small><br>';
        }
        if ($ip = $row->getExtraProperty('ip')) {
            $html .= '<small class="text-muted">IP: '.e($ip).'</small>';
        } elseif ($row->getExtraProperty('source') === 'console') {
            $html .= '<small class="text-muted">'.($es ? 'Proceso automático' : 'Automatic process').'</small>';
        }

        return $html;
    }

    private static function value($value): string
    {
        if ($value === null || $value === '') {
            return '<em class="text-muted">∅</em>';
        }

        return e(Str::limit(is_scalar($value) ? (string) $value : json_encode($value), 80));
    }

    private static function spanish(): bool
    {
        return str_starts_with(app()->getLocale(), 'es');
    }
}
