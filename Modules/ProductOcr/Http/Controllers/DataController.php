<?php
namespace Modules\ProductOcr\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController implements AdminMenuContributor
{
    public function superadmin_package(): array
    {
        return [['name' => 'productocr_module', 'label' => 'OCR de productos', 'default' => false]];
    }

    /**
     * Permisos que aparecen en el editor de roles en cuanto se instala el módulo.
     */
    public function user_permissions(): array
    {
        return [
            ['value' => 'productocr.use', 'label' => 'Agregar productos con OCR (requiere además "Agregar producto")', 'default' => false],
        ];
    }

    public function adminMenuModule(): string { return 'ProductOcr'; }

    public function adminMenuSlots(): array { return [self::SLOT_AFTER_PRODUCTS]; }

    public function adminMenuPriority(): int { return 20; }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_PRODUCTS): void
    {
        $user = auth()->user();
        if (! $user?->can('product.create') || ! ($user->can('superadmin') || $user->can('productocr.use'))) return;
        $businessId = (int) session('user.business_id');
        $included = app(ModuleUtil::class)->hasThePermissionInSubscription($businessId, 'productocr_module');
        $subMenu = AdminLTEPresenter::submenu();
        $label = '<i class="fa fas fa-camera"></i> <span>Agregar producto con OCR'.($included ? '' : ' (no incluido en plan)').'</span>';
        if ($included) {
            $subMenu->add(Link::to(action('ProductController@create').'#product-ocr', $label));
        } else {
            $subMenu->add(Link::to('#', $label)->addClass('disabled'));
        }
        $menu->submenu(AdminLTEPresenter::submenuToggle('fa fas fa-camera', 'OCR de productos'), $subMenu);
    }
}
