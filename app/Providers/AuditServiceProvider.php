<?php

namespace App\Providers;

use App\Observers\AuditObserver;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

/**
 * Auditoría automática del sistema (Reportes → Registro de actividad).
 * Para auditar otro modelo, agrégalo a $models.
 */
class AuditServiceProvider extends ServiceProvider
{
    /** Modelos auditados: cada alta, cambio o baja queda registrada. */
    protected array $models = [
        // Ventas, compras, gastos, transferencias, ajustes, devoluciones, cotizaciones…
        \App\Models\Transaction::class,
        \App\Models\TransactionPayment::class,
        \App\Models\CashRegister::class,
        // Catálogo y precios
        \App\Models\Product::class,
        \App\Models\Variation::class,
        \App\Models\VariationGroupPrice::class,
        \App\Models\Category::class,
        \App\Models\Brands::class,
        \App\Models\Unit::class,
        \App\Models\Warranty::class,
        \App\Models\SellingPriceGroup::class,
        \App\Models\Discount::class,
        \App\Models\TaxRate::class,
        // Personas y accesos
        \App\Models\Contact::class,
        \App\Models\CustomerGroup::class,
        \App\Models\User::class,
        \Spatie\Permission\Models\Role::class,
        // Configuración
        \App\Models\Business::class,
        \App\Models\BusinessLocation::class,
        \App\Models\InvoiceScheme::class,
        \App\Models\InvoiceLayout::class,
        \App\Models\ExpenseCategory::class,
        \App\Models\TypesOfService::class,
        // Cuentas y contabilidad
        \App\Models\Account::class,
        \App\Models\AccountTransaction::class,
    ];

    /** Modelos de módulos: se auditan solo si el módulo existe. */
    protected array $optionalModels = [
        'Modules\\Ecommerce\\Entities\\EcommerceOrder',
    ];

    public function register(): void
    {
        $this->app->singleton(AuditRecorder::class);
    }

    public function boot(): void
    {
        foreach ($this->models as $model) {
            if (class_exists($model)) {
                $model::observe(AuditObserver::class);
            }
        }
        foreach ($this->optionalModels as $model) {
            // Revisar el archivo antes que class_exists: si el módulo se borró pero el
            // classmap de Composer quedó viejo, class_exists intentaría incluir un archivo inexistente.
            $file = base_path(str_replace('\\', '/', $model).'.php');
            if (is_file($file) && class_exists($model)) {
                $model::observe(AuditObserver::class);
            }
        }

        // Evitar duplicados con los registros manuales (activityLog) de la misma petición.
        Activity::created(fn (Activity $activity) => $this->app->make(AuditRecorder::class)->markManual($activity));

        // Escribir al terminar la petición / comando / trabajo en cola.
        $this->app->terminating(fn () => $this->app->make(AuditRecorder::class)->flush());
        Queue::after(fn () => $this->app->make(AuditRecorder::class)->flush());
    }
}
