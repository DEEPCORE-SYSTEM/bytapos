<?php

namespace App\Services\Audit;

use App\Http\Middleware\AuditAccessMiddleware;
use Spatie\Activitylog\Models\Activity;

/** Etiquetas y resúmenes del registro de actividades. */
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

    public static function summary(Activity $activity, array $transactionTypes): string
    {
        if ($activity->log_name === AuditAccessMiddleware::BUSINESS_LOG) {
            return match ($activity->getExtraProperty('operation')) {
                'POST /opening-stock/save' => __('lang_v1.audit_opening_stock_request'),
                'POST /products/bulk-update-location' => __('lang_v1.audit_product_location_request'),
                default => __('lang_v1.business_request'),
            };
        }

        $action = trans('lang_v1.'.$activity->description);
        if (! is_string($action) || $action === 'lang_v1.'.$activity->description) {
            $action = __('messages.action');
        }

        if (in_array($activity->description, ['login', 'logout'], true)) {
            return $action;
        }

        $labels = self::NAMES[$activity->subject_type] ?? null;
        $subject = $labels[self::spanish() ? 0 : 1] ?? null;
        if ($activity->subject_type === \App\Models\Transaction::class) {
            $type = $activity->transaction_type
                ?? $activity->getExtraProperty('attributes.type')
                ?? $activity->getExtraProperty('old.type');

            if (is_string($type)) {
                $subject = $transactionTypes[$type] ?? $subject;
            }
        }

        return $subject ? $subject.' · '.$action : $action;
    }

    private static function spanish(): bool
    {
        return str_starts_with(app()->getLocale(), 'es');
    }
}
