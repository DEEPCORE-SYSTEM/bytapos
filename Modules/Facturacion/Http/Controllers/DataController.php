<?php

namespace Modules\Facturacion\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Models\Transaction;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Modules\Facturacion\Services\PosEmissionService;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    public function superadmin_package()
    {
        return [[
            'name' => 'facturacion_module',
            'label' => 'Facturacion electronica',
            'default' => false,
        ]];
    }

    public function get_pos_screen_view(array $params = []): array
    {
        $businessId = (int) session()->get('user.business_id');
        if (! $this->subscriptionEnabled($businessId)) {
            return [];
        }

        $status = app(PosEmissionService::class)->configurationStatus($businessId);
        $transaction = $params['transaction'] ?? null;
        $status['selected_type'] = $transaction instanceof Transaction
            ? ($transaction->sunat_voucher_type ?: 'ticket')
            : ($status['configured'] ? '03' : 'ticket');

        return [
            'view_path' => 'facturacion::pos.document_selector',
            'module_js_path' => 'facturacion::pos.document_selector_js',
            'view_data' => $status,
        ];
    }

    public function validate_pos_sale(array $data): ?string
    {
        if (! $this->subscriptionEnabled((int) $data['business_id'])) {
            return null;
        }

        return app(PosEmissionService::class)->validateSaleChoice(
            (int) $data['business_id'],
            $data['input']
        );
    }

    public function after_sale_saved(array $data): void
    {
        if (! $this->subscriptionEnabled((int) $data['transaction']->business_id)) {
            return;
        }

        app(PosEmissionService::class)->persistIntent($data['transaction'], $data['input']);
    }

    public function after_sale_committed(array $data): ?array
    {
        $transaction = $data['transaction'];
        if (! $transaction instanceof Transaction) {
            return null;
        }

        if (! $this->subscriptionEnabled((int) $transaction->business_id)) {
            return null;
        }

        return app(PosEmissionService::class)->emit($transaction->fresh());
    }

    public function adminMenuModule(): string
    {
        return 'Facturacion';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 80;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $user = auth()->user();
        if ($user === null) {
            return;
        }

        $businessId = (int) session()->get('user.business_id');
        if (! $this->subscriptionEnabled($businessId)) {
            return;
        }

        $isSuperadmin = $user->can('superadmin');
        $canView = $isSuperadmin
            || $user->hasAnyPermission(['sell.view', 'direct_sell.view', 'view_own_sell_only', 'print_invoice']);
        $canConfigure = $isSuperadmin || $user->can('business_settings.access');

        if (! $canView && ! $canConfigure) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if ($canView) {
            $subMenu->add(Link::to(
                route('facturacion.index'),
                '<span>Comprobantes</span>'
            ));
        }

        if ($canConfigure) {
            $subMenu->add(Link::to(
                route('facturacion.settings'),
                '<span>Ajustes SUNAT</span>'
            ));
        }

        $menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-file-invoice', 'Facturación Electrónica'),
            $subMenu
        );
    }

    private function subscriptionEnabled(int $businessId): bool
    {
        return app(ModuleUtil::class)->hasThePermissionInSubscription($businessId, 'facturacion_module');
    }
}
