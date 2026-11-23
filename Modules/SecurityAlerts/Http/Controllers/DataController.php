<?php

namespace Modules\SecurityAlerts\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController implements AdminMenuContributor
{
    public function superadmin_package(): array
    {
        return [['name' => 'securityalerts_module', 'label' => 'Alertas de seguridad', 'default' => false]];
    }

    public function user_permissions(): array
    {
        return [
            ['value' => 'securityalerts.view', 'label' => 'Ver alertas de seguridad', 'default' => false],
            ['value' => 'securityalerts.configure', 'label' => 'Configurar alertas de seguridad', 'default' => false],
        ];
    }

    public function adminMenuModule(): string { return 'SecurityAlerts'; }
    public function adminMenuSlots(): array { return [self::SLOT_AFTER_SETTINGS]; }
    public function adminMenuPriority(): int { return 85; }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $user = auth()->user();
        $businessId = (int) session('user.business_id');
        $util = app(ModuleUtil::class);
        if (! $user || ! $businessId || ! $util->hasThePermissionInSubscription($businessId, 'securityalerts_module')) return;
        if (! $util->is_admin($user, $businessId) && ! $user->can('superadmin') && ! $user->canAny(['securityalerts.view', 'securityalerts.configure'])) return;
        $submenu = AdminLTEPresenter::submenu();
        $submenu->add(Link::to(route('securityalerts.index'), '<span>Configuración e historial</span>'));
        $menu->submenu(AdminLTEPresenter::submenuToggle('fa fas fa-shield-alt', 'Alertas de seguridad'), $submenu);
    }
}
