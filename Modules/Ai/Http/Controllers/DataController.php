<?php

namespace Modules\Ai\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use App\Http\Presenters\AdminLTEPresenter;
use App\Utils\ModuleUtil;
use Illuminate\Routing\Controller;
use Modules\Ai\Utils\AiUtil;
use Spatie\Menu\Laravel\Link;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    public function superadmin_package()
    {
        return [[
            'name' => 'ai_module',
            'label' => __('ai::lang.ai_center'),
            'default' => false,
        ]];
    }

    public function user_permissions()
    {
        return [
            ['value' => 'ai.view_dashboard', 'label' => __('ai::lang.permission_view_dashboard'), 'default' => false],
            ['value' => 'ai.manage_settings', 'label' => __('ai::lang.permission_manage_settings'), 'default' => false],
            ['value' => 'ai.manage_documents', 'label' => __('ai::lang.permission_manage_documents'), 'default' => false],
            ['value' => 'ai.manage_datasets', 'label' => __('ai::lang.permission_manage_datasets'), 'default' => false],
            ['value' => 'ai.manage_runs', 'label' => __('ai::lang.permission_manage_runs'), 'default' => false],
        ];
    }

    public function adminMenuModule(): string
    {
        return 'Ai';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 50;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        $businessId = (int) session()->get('user.business_id');
        if (! app(ModuleUtil::class)->hasThePermissionInSubscription($businessId, 'ai_module')) {
            return;
        }

        $aiUtil = app(AiUtil::class);
        $user = auth()->user();

        $canViewDashboard = $aiUtil->userCanAccess($user, ['ai.view_dashboard']);
        $canManageSettings = $aiUtil->userCanAccess($user, ['ai.manage_settings']);
        $canManageDocuments = $aiUtil->userCanAccess($user, ['ai.manage_documents']);
        $canManageDatasets = $aiUtil->userCanAccess($user, ['ai.manage_datasets']);
        $canManageRuns = $aiUtil->userCanAccess($user, ['ai.manage_runs']);
        $canAccessLab = $canViewDashboard || $canManageSettings || $canManageDocuments || $canManageDatasets || $canManageRuns;

        if (! ($canViewDashboard || $canManageSettings || $canManageDocuments || $canManageDatasets || $canManageRuns)) {
            return;
        }

        $subMenu = AdminLTEPresenter::submenu();

        if ($canViewDashboard) {
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiController@index'), '<i class="fa fas fa-chart-line"></i> <span>'.__('ai::lang.dashboard').'</span>'));
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiController@commercial'), '<i class="fa fas fa-briefcase"></i> <span>'.__('ai::lang.commercial_intelligence').'</span>'));
        }

        if ($canAccessLab) {
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiLabController@index'), '<i class="fa fas fa-flask"></i> <span>'.__('ai::lang.lab').'</span>'));
        }

        if ($canManageSettings) {
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiController@settings'), '<i class="fa fas fa-sliders-h"></i> <span>'.__('ai::lang.settings').'</span>'));
        }

        if ($canManageDocuments) {
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiController@documents'), '<i class="fa fas fa-book"></i> <span>'.__('ai::lang.documents').'</span>'));
        }

        if ($canManageDatasets) {
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiController@datasets'), '<i class="fa fas fa-database"></i> <span>'.__('ai::lang.datasets').'</span>'));
        }

        if ($canManageRuns) {
            $subMenu->add(Link::to(action('\\Modules\\Ai\\Http\\Controllers\\AiController@runs'), '<i class="fa fas fa-microchip"></i> <span>'.__('ai::lang.training_runs').'</span>'));
        }

        $menu->submenu(
            AdminLTEPresenter::submenuToggle('fa fas fa-robot', __('ai::lang.ai_center')),
            $subMenu
        );
    }
}
