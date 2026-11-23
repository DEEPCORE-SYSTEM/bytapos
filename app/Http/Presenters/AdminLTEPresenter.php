<?php

namespace App\Http\Presenters;

use Spatie\Menu\Laravel\Menu;

class AdminLTEPresenter
{
    public static function build(Menu $menu): Menu
    {
        return $menu
            ->addClass('nav sidebar-menu flex-column')
            ->setAttribute('data-lte-toggle', 'treeview')
            ->setAttribute('data-accordion', 'false')
            ->setAttribute('role', 'menu')
            ->setActiveClass('active');
    }

    public static function submenu(): Menu
    {
        return Menu::new()
            ->addClass('nav nav-treeview')
            ->addParentClass('nav-item');
    }

    public static function submenuToggle(string $icon, string $label): string
    {
        return '<a href="#" class="nav-link">'
            .'<i class="nav-icon '.e($icon).'"></i>'
            .'<p>'.e($label).'<i class="nav-arrow bi bi-chevron-right"></i></p>'
            .'</a>';
    }
}
