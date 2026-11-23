<?php

namespace App\Contracts;

use Spatie\Menu\Laravel\Menu;

interface AdminMenuContributor
{
    /**
     * Module service providers must tag their contributor with this value.
     * Disabled providers are not loaded; uninstalled modules are filtered by
     * AdminSidebarMenu until their version property is created again.
     */
    public const TAG = 'admin.sidebar.menu';

    public const SLOT_BEFORE_HOME = 'before_home';

    public const SLOT_AFTER_PRODUCTS = 'after_products';

    public const SLOT_SETTINGS = 'settings';

    public const SLOT_AFTER_SETTINGS = 'after_settings';

    public function adminMenuModule(): string;

    /**
     * @return list<string>
     */
    public function adminMenuSlots(): array;

    public function adminMenuPriority(): int;

    public function modifyAdminMenu(Menu $menu, string $slot = self::SLOT_AFTER_SETTINGS): void;
}
