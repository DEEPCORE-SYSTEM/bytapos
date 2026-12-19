<?php

namespace Modules\Ecommerce\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Permisos del módulo Ecommerce.
 *
 * Solo cuentan los permisos propios del módulo (más superadmin y el rol Admin
 * del negocio, que Gate::before resuelve dentro de `$user->can()`). Ya no se
 * aceptan permisos de ventas o de configuración general como equivalentes.
 */
class EcommerceAccess
{
    public const VIEW_DASHBOARD = 'ecommerce.view_dashboard';

    public const SETTINGS_GENERAL = 'ecommerce.settings_general';
    public const SETTINGS_DESIGN = 'ecommerce.settings_design';
    public const SETTINGS_COMMERCIAL = 'ecommerce.settings_commercial';
    public const SETTINGS_PAYMENT = 'ecommerce.settings_payment';
    public const SETTINGS_CONTACT = 'ecommerce.settings_contact';

    public const VIEW_ORDERS = 'ecommerce.view_orders';
    public const VIEW_ALL_LOCATIONS = 'ecommerce.view_all_locations';
    public const UPDATE_ORDER_STATUS = 'ecommerce.update_order_status';
    public const BATCH_UPDATE_STATUS = 'ecommerce.batch_update_status';
    public const CANCEL_ORDERS = 'ecommerce.cancel_orders';
    public const VIEW_PAYMENT_PROOF = 'ecommerce.view_payment_proof';
    public const APPROVE_PAYMENTS = 'ecommerce.approve_payments';

    /** Claves de ajustes de la tienda agrupadas por la pestaña/permiso que las controla. */
    public const SETTINGS_FIELDS = [
        self::SETTINGS_GENERAL => [
            'enabled', 'show_out_of_stock_products', 'order_prefix',
            'default_order_status', 'default_location_id', 'enabled_location_ids',
        ],
        self::SETTINGS_DESIGN => [
            'hero_title', 'store_tagline', 'hero_subtitle', 'store_notice', 'hero_banners', 'hero_style',
            'landing_theme_preset', 'landing_bg_color', 'landing_accent_color', 'landing_accent_secondary',
            'landing_sections', 'landing_content',
        ],
        self::SETTINGS_COMMERCIAL => [
            'enable_free_shipping_bar', 'free_shipping_threshold', 'enable_whatsapp_buy_button',
            'enable_catalog_sorting', 'enable_hero_slider', 'enable_order_whatsapp_notify',
        ],
        self::SETTINGS_PAYMENT => [
            'payment_yape_number', 'payment_yape_holder', 'payment_plin_number',
            'payment_bank_details', 'payment_instructions',
        ],
        self::SETTINGS_CONTACT => [
            'whatsapp_number', 'contact_phone', 'contact_email', 'store_hours', 'facebook_url',
        ],
    ];

    public static function all(): array
    {
        return [
            self::VIEW_DASHBOARD,
            self::SETTINGS_GENERAL, self::SETTINGS_DESIGN, self::SETTINGS_COMMERCIAL,
            self::SETTINGS_PAYMENT, self::SETTINGS_CONTACT,
            self::VIEW_ORDERS, self::VIEW_ALL_LOCATIONS, self::UPDATE_ORDER_STATUS,
            self::BATCH_UPDATE_STATUS, self::CANCEL_ORDERS,
            self::VIEW_PAYMENT_PROOF, self::APPROVE_PAYMENTS,
        ];
    }

    public static function can(?User $user, string $permission): bool
    {
        return $user !== null && ($user->can('superadmin') || $user->can($permission));
    }

    public static function canAny(?User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (self::can($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    public static function canAccessSettings(?User $user): bool
    {
        return self::canAny($user, array_keys(self::SETTINGS_FIELDS));
    }

    /** Limita una consulta de pedidos a las sucursales permitidas del usuario. */
    public static function restrictOrdersToLocations(Builder $query, ?User $user): Builder
    {
        if ($user === null || self::can($user, self::VIEW_ALL_LOCATIONS)) {
            return $query;
        }

        $permitted = $user->permitted_locations();
        if ($permitted === 'all') {
            return $query;
        }

        return $query->whereIn($query->getModel()->getTable().'.location_id', array_map('intval', (array) $permitted));
    }

    public static function canSeeOrderLocation(?User $user, ?int $locationId): bool
    {
        if ($user === null) {
            return false;
        }
        if (self::can($user, self::VIEW_ALL_LOCATIONS)) {
            return true;
        }

        $permitted = $user->permitted_locations();

        return $permitted === 'all' || in_array((int) $locationId, array_map('intval', (array) $permitted), true);
    }
}
