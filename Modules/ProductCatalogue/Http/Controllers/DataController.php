<?php

namespace Modules\ProductCatalogue\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    /**
     * Defines module as a superadmin package.
     *
     * @return array
     */
    public function superadmin_package()
    {
        return [
            [
                'name' => 'productcatalogue_module',
                'label' => __('productcatalogue::lang.productcatalogue_module'),
                'default' => false,
            ],
        ];
    }

    /**
     * Permisos que aparecen en el editor de roles en cuanto se instala el módulo.
     */
    public function user_permissions(): array
    {
        return [
            ['value' => 'productcatalogue.generate_qr', 'label' => 'Ver el menú Catalogue QR y generar el código QR del catálogo', 'default' => false],
        ];
    }

    /**
     * Adds Catalogue QR menus
     *
     * @return null
     */
    public function adminMenuModule(): string
    {
        return 'ProductCatalogue';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 70;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $business_id = session()->get('user.business_id');
        $module_util = new ModuleUtil;
        $is_productcatalogue_enabled = (bool) $module_util->hasThePermissionInSubscription($business_id, 'productcatalogue_module', 'superadmin_package');

        $user = auth()->user();
        $can_generate_qr = $user && ($user->can('superadmin') || $user->can('productcatalogue.generate_qr'));

        if ($is_productcatalogue_enabled && $can_generate_qr) {
            $menu->add(Link::to(
                action('\Modules\ProductCatalogue\Http\Controllers\ProductCatalogueController@generateQr'),
                '<i class="fa fas fa-qrcode"></i> <span>'.__('productcatalogue::lang.catalogue_qr').'</span>'
            ));
        }
    }
}
