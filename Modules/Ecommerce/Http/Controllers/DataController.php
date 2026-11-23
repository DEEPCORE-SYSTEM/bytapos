<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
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

    public function user_permissions()
    {
        return [
            [
                'value' => 'ecommerce.manage_store',
                'label' => __('ecommerce::lang.manage_store_settings'),
                'default' => false,
            ],
            [
                'value' => 'ecommerce.view_orders',
                'label' => __('ecommerce::lang.view_online_orders'),
                'default' => false,
            ],
            [
                'value' => 'ecommerce.update_orders',
                'label' => __('ecommerce::lang.update_online_orders'),
                'default' => false,
            ],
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

        $ecommerceUtil = $this->ecommerceUtil();
        $user = auth()->user();
        $canManageStore = $ecommerceUtil->userCanAccess($user, ['ecommerce.manage_store']);
        $canViewOrders = $ecommerceUtil->userCanAccess($user, ['ecommerce.view_orders', 'ecommerce.update_orders']);

        if (! ($canManageStore || $canViewOrders)) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        $subMenu->add(Link::to(
            action('\Modules\Ecommerce\Http\Controllers\EcommerceController@index'),
            '<i class="fa fas fa-store"></i> <span>'.__('ecommerce::lang.dashboard').'</span>'
        ));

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
