<?php

namespace Modules\Connector\Http\Controllers;

use App\Contracts\AdminMenuContributor;
use Illuminate\Routing\Controller;
use Spatie\Menu\Laravel\Menu;

class DataController extends Controller implements AdminMenuContributor
{
    public function superadmin_package()
    {
        return [
            [
                'name' => 'connector_module',
                'label' => __('connector::lang.connector_module'),
                'default' => false,
            ],
        ];
    }

    /**
     * Adds Connector menus
     *
     * @return null
     */
    public function adminMenuModule(): string
    {
        return 'Connector';
    }

    public function adminMenuSlots(): array
    {
        return [self::SLOT_AFTER_SETTINGS];
    }

    public function adminMenuPriority(): int
    {
        return 60;
    }

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void
    {
        // Connector remains available through its routes and API, but it is
        // intentionally hidden from the owner-facing administration sidebar.

    }
}
