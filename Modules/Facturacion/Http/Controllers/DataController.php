<?php

namespace Modules\Facturacion\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Models\Transaction;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Modules\Facturacion\Services\FacturacionAccess;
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

    /**
     * Permisos que aparecen en el editor de roles en cuanto se instala el módulo.
     */
    public function user_permissions(): array
    {
        $comprobantes = 'Comprobantes';
        $emision = 'Emisión en POS';
        $ajustes = 'Ajustes SUNAT';

        return [
            ['value' => FacturacionAccess::VIEW_ALL, 'label' => 'Ver todos los comprobantes (de sus sucursales)', 'default' => false, 'group' => $comprobantes],
            ['value' => FacturacionAccess::VIEW_OWN, 'label' => 'Ver solo los comprobantes de sus propias ventas', 'default' => false, 'group' => $comprobantes],
            ['value' => FacturacionAccess::DOWNLOAD, 'label' => 'Descargar XML y CDR', 'default' => false, 'group' => $comprobantes],
            ['value' => FacturacionAccess::RESEND, 'label' => 'Enviar o reenviar manualmente a SUNAT', 'default' => false, 'group' => $comprobantes],
            ['value' => FacturacionAccess::RECOVER_CDR, 'label' => 'Recuperar CDR de comprobantes con envío incierto', 'default' => false, 'group' => $comprobantes],
            ['value' => FacturacionAccess::EMIT_BOLETA, 'label' => 'Emitir boleta electrónica', 'default' => false, 'group' => $emision],
            ['value' => FacturacionAccess::EMIT_FACTURA, 'label' => 'Emitir factura electrónica', 'default' => false, 'group' => $emision],
            ['value' => FacturacionAccess::SETTINGS_EMISOR, 'label' => 'Editar datos del emisor (RUC, razón social, dirección fiscal)', 'default' => false, 'group' => $ajustes],
            ['value' => FacturacionAccess::SETTINGS_SERIES, 'label' => 'Editar series y tratamiento tributario', 'default' => false, 'group' => $ajustes],
            ['value' => FacturacionAccess::SETTINGS_CREDENTIALS, 'label' => 'Editar credenciales SOL, certificado digital y ambiente', 'default' => false, 'group' => $ajustes],
        ];
    }

    public function get_pos_screen_view(array $params = []): array
    {
        $businessId = (int) session()->get('user.business_id');
        if (! $this->subscriptionEnabled($businessId)) {
            return [];
        }

        $status = app(PosEmissionService::class)->configurationStatus($businessId);
        $transaction = $params['transaction'] ?? null;
        $status['allowed_types'] = FacturacionAccess::emittableTypes(auth()->user());
        $status['selected_type'] = $transaction instanceof Transaction
            ? ($transaction->sunat_voucher_type ?: 'ticket')
            : ($status['configured'] ? '03' : 'ticket');
        if (! in_array($status['selected_type'], $status['allowed_types'], true)) {
            $status['selected_type'] = 'ticket';
        }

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

        $canView = FacturacionAccess::canViewComprobantes($user);
        $canConfigure = FacturacionAccess::canAccessSettings($user);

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
