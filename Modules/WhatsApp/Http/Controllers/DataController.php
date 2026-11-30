<?php

namespace Modules\WhatsApp\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Modules\WhatsApp\Services\WhatsAppAccess;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    public function superadmin_package()
    {
        return [[
            'name' => 'whatsapp_module',
            'label' => __('whatsapp::lang.module_name'),
            'default' => false,
        ]];
    }

    public function user_permissions()
    {
        return [
            ['value' => WhatsAppAccess::ATTEND, 'label' => __('whatsapp::lang.permission_attend'), 'default' => false],
            ['value' => WhatsAppAccess::CONFIGURE, 'label' => __('whatsapp::lang.permission_configure'), 'default' => false],
        ];
    }

    public function adminMenuModule(): string
    {
        return 'WhatsApp';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 55;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $businessId = (int) session()->get('user.business_id');
        if (! app(ModuleUtil::class)->hasThePermissionInSubscription($businessId, 'whatsapp_module')) {
            return;
        }

        $access = app(WhatsAppAccess::class);
        $user = auth()->user();
        $canAttend = $access->canAttend($user, $businessId);
        $canConfigure = $access->canConfigure($user, $businessId);
        if (! $canAttend && ! $canConfigure) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();
        if ($canAttend) {
            $subMenu->add(Link::to(route('whatsapp.inbox'), '<i class="fa fas fa-inbox"></i> <span>'.e(__('whatsapp::lang.inbox')).'</span>'));
            $subMenu->add(Link::to(route('whatsapp.catalogue'), '<i class="fa fas fa-book-open"></i> <span>'.e(__('whatsapp::lang.catalogue')).'</span>'));
        }
        if ($canConfigure) {
            $subMenu->add(Link::to(route('whatsapp.settings'), '<i class="fa fas fa-sliders-h"></i> <span>'.e(__('whatsapp::lang.settings')).'</span>'));
        }

        $menu->submenu(
            AdminLTEPresenter::submenuToggle('fab fa-whatsapp', __('whatsapp::lang.module_name')),
            $subMenu
        );
    }
}
