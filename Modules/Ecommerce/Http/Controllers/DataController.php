<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Modules\Ecommerce\Services\EcommerceAccess;
use Modules\Ecommerce\Utils\EcommerceUtil;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    public function superadmin_package()
    {
        return [[
            'name' => 'ecommerce_module',
            'label' => __('ecommerce::lang.ecommerce'),
            'default' => false,
        ]];
    }

    public function parse_notification($notification)
    {
        if ($notification->type !== \Modules\Ecommerce\Notifications\EcommerceAdminAlert::class) {
            return [];
        }

        $data = $notification->data;

        return [
            'msg' => '<strong>'.e($data['title'] ?? 'Ecommerce').'</strong><br>'.e($data['message'] ?? ''),
            'icon_class' => 'fas fa-shopping-cart bg-info text-white bg-aqua',
            'link' => $data['url'] ?? route('ecommerce.orders.index'),
            'read_at' => $notification->read_at,
            'created_at' => $notification->created_at->diffForHumans(),
        ];
    }

    /**
     * Permisos que aparecen en el editor de roles en cuanto se instala el módulo.
     */
    public function user_permissions(): array
    {
        return [
            ['value' => EcommerceAccess::VIEW_DASHBOARD, 'label' => 'Ver panel de Ecommerce', 'default' => false, 'group' => 'Panel'],
            ['value' => EcommerceAccess::SETTINGS_GENERAL, 'label' => 'Ajustes: general (tienda activa, prefijo, estado inicial, sucursales)', 'default' => false, 'group' => 'Ajustes de la tienda'],
            ['value' => EcommerceAccess::SETTINGS_DESIGN, 'label' => 'Ajustes: diseño (portada, eslogan, aviso, banners)', 'default' => false, 'group' => 'Ajustes de la tienda'],
            ['value' => EcommerceAccess::SETTINGS_COMMERCIAL, 'label' => 'Ajustes: herramientas comerciales (envío gratis, botón WhatsApp, slider)', 'default' => false, 'group' => 'Ajustes de la tienda'],
            ['value' => EcommerceAccess::SETTINGS_PAYMENT, 'label' => 'Ajustes: medios de pago (Yape, Plin, banco, instrucciones)', 'default' => false, 'group' => 'Ajustes de la tienda'],
            ['value' => EcommerceAccess::SETTINGS_CONTACT, 'label' => 'Ajustes: contacto y redes sociales', 'default' => false, 'group' => 'Ajustes de la tienda'],
            ['value' => EcommerceAccess::VIEW_ORDERS, 'label' => 'Ver pedidos online (lista, kanban y detalle)', 'default' => false, 'group' => 'Pedidos'],
            ['value' => EcommerceAccess::VIEW_ALL_LOCATIONS, 'label' => 'Ver pedidos de todas las sucursales (sin esto, solo las suyas)', 'default' => false, 'group' => 'Pedidos'],
            ['value' => EcommerceAccess::UPDATE_ORDER_STATUS, 'label' => 'Cambiar estado de pedidos y notas internas', 'default' => false, 'group' => 'Pedidos'],
            ['value' => EcommerceAccess::BATCH_UPDATE_STATUS, 'label' => 'Cambiar estado de varios pedidos a la vez', 'default' => false, 'group' => 'Pedidos'],
            ['value' => EcommerceAccess::CANCEL_ORDERS, 'label' => 'Cancelar pedidos', 'default' => false, 'group' => 'Pedidos'],
            ['value' => EcommerceAccess::VIEW_PAYMENT_PROOF, 'label' => 'Ver y descargar comprobantes de pago', 'default' => false, 'group' => 'Pagos'],
            ['value' => EcommerceAccess::APPROVE_PAYMENTS, 'label' => 'Aprobar o rechazar pagos', 'default' => false, 'group' => 'Pagos'],
        ];
    }

    public function adminMenuModule(): string
    {
        return 'Ecommerce';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 40;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $businessId = (int) session()->get('user.business_id');
        if (! app(ModuleUtil::class)->hasThePermissionInSubscription($businessId, 'ecommerce_module')) {
            return;
        }

        $user = auth()->user();
        $canViewDashboard = EcommerceAccess::can($user, EcommerceAccess::VIEW_DASHBOARD);
        $canManageStore = EcommerceAccess::canAccessSettings($user);
        $canViewOrders = EcommerceAccess::can($user, EcommerceAccess::VIEW_ORDERS);

        if (! ($canViewDashboard || $canManageStore || $canViewOrders)) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        if ($canViewDashboard) {
            $subMenu->add(Link::to(
                action('\Modules\Ecommerce\Http\Controllers\EcommerceController@index'),
                '<i class="fa fas fa-store"></i> <span>'.__('ecommerce::lang.dashboard').'</span>'
            ));
        }

        if ($canManageStore) {
            $subMenu->add(Link::to(
                action('\Modules\Ecommerce\Http\Controllers\EcommerceController@settings'),
                '<i class="fa fas fa-cog"></i> <span>'.__('ecommerce::lang.store_settings').'</span>'
            ));
        }

        if ($canViewOrders) {
            $subMenu->add(Link::to(
                action('\Modules\Ecommerce\Http\Controllers\EcommerceOrderController@index'),
                '<i class="fa fas fa-shopping-bag"></i> <span>'.__('ecommerce::lang.online_orders').'</span>'
            ));
        }

        $menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-shopping-cart', __('ecommerce::lang.ecommerce')),
            $subMenu
        );
    }

    protected function ecommerceUtil(): EcommerceUtil
    {
        return app(EcommerceUtil::class);
    }
}
