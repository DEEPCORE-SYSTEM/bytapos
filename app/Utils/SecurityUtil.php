<?php

namespace App\Utils;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SecurityUtil
{
    public static function sanitizeUrlForLog(?string $url): string
    {
        $url = strtok((string) $url, '?') ?: '';

        return preg_replace(
            '~/(invoice|quote|pay|cpe|password/reset|restablecer-password)/[^/]+~i',
            '/$1/***REDACTED***',
            $url
        ) ?? $url;
    }

    public static function redactSensitiveData(array $data): array
    {
        $exactFields = [
            'password', 'password_confirmation', 'current_password', 'new_password',
            'token', 'api_key', 'credit_card', 'cvv', 'ssn', 'card_security',
            'card_number', 'bank_account', 'bank_account_number', 'tax_id', 'stripe_token', 'stripetoken',
            'razorpay_payment_id', 'clave_sol', 'sol_password', 'certificate_password',
            'client_secret', 'access_token', 'refresh_token', 'authorization', 'cookie', 'license_key', 'activation_secret',
        ];

        foreach ($data as $field => $value) {
            $normalized = strtolower((string) $field);
            if (in_array($normalized, $exactFields, true)
                || str_contains($normalized, 'password')
                || str_contains($normalized, 'secret')
                || str_contains($normalized, 'license_key')
                || str_ends_with($normalized, '_token')) {
                $data[$field] = '***REDACTED***';
            } elseif (is_array($value)) {
                $data[$field] = self::redactSensitiveData($value);
            }
        }

        return $data;
    }

    public static function canAccessModule($moduleName)
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        $enabledModules = Session::get('business.enabled_modules', []);
        
        if (!in_array($moduleName, $enabledModules)) {
            return false;
        }

        return $user->canAccessModule($moduleName);
    }

    public static function canAccessAllModules(array $moduleNames)
    {
        foreach ($moduleNames as $moduleName) {
            if (!self::canAccessModule($moduleName)) {
                return false;
            }
        }
        return true;
    }

    public static function canAccessAnyModule(array $moduleNames)
    {
        foreach ($moduleNames as $moduleName) {
            if (self::canAccessModule($moduleName)) {
                return true;
            }
        }
        return false;
    }

    public static function getAccessibleModules()
    {
        $user = Auth::user();
        
        if (!$user) {
            return [];
        }

        $enabledModules = Session::get('business.enabled_modules', []);
        $accessibleModules = [];

        foreach ($enabledModules as $moduleName) {
            if ($user->canAccessModule($moduleName)) {
                $accessibleModules[] = $moduleName;
            }
        }

        return $accessibleModules;
    }

    public static function isFeatureEnabled($featureName, $settingsType = 'common_settings')
    {
        $settings = Session::get("business.{$settingsType}", []);
        return !empty($settings[$featureName]);
    }

    public static function canAccessFeature($featureName, $permission, $settingsType = 'common_settings')
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        if (!self::isFeatureEnabled($featureName, $settingsType)) {
            return false;
        }

        return $user->can($permission);
    }

    public static function canAccessFeatureWithAnyPermission($featureName, array $permissions, $settingsType = 'common_settings')
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        if (!self::isFeatureEnabled($featureName, $settingsType)) {
            return false;
        }

        return $user->canAny($permissions);
    }

    public static function getSecurityContext()
    {
        $user = Auth::user();
        
        if (!$user) {
            return [
                'is_authenticated' => false,
                'is_admin' => false,
                'is_superadmin' => false,
                'business_id' => null,
                'accessible_modules' => [],
                'permissions' => []
            ];
        }

        return [
            'is_authenticated' => true,
            'is_admin' => $user->isAdmin(),
            'is_superadmin' => $user->isSuperAdmin(),
            'business_id' => Session::get('business.id'),
            'accessible_modules' => self::getAccessibleModules(),
            'permissions' => [
                'user_management' => $user->canAccessUserManagement(),
                'contacts' => $user->canAccessContacts(),
                'products' => $user->canAccessProducts(),
                'purchases' => $user->canAccessPurchases(),
                'sales' => $user->canAccessSales(),
                'reports' => $user->canAccessReports(),
                'settings' => $user->canAccessSettings(),
                'all_locations' => $user->canAccessAllLocations(),
            ]
        ];
    }

    public static function validateModuleMenuData($moduleName, $menuData)
    {
        if (empty($menuData) || !is_array($menuData)) {
            return false;
        }

        if (!self::canAccessModule($moduleName)) {
            return false;
        }


        return true;
    }

    public static function getModulePermissions($moduleName)
    {
        $permissions = [
            'restaurant' => [
                'crud_all_bookings', 'crud_own_bookings',
                'access_tables', 'access_types_of_service'
            ],
            'manufacturing' => [
                'manufacturing.view', 'manufacturing.create',
                'manufacturing.update', 'manufacturing.delete'
            ],
            'repair' => [
                'repair.view', 'repair.create', 'repair.update', 'repair.delete',
                'repair_status.update', 'repair_status.access',
                'job_sheet.create', 'job_sheet.edit', 'job_sheet.delete'
            ],
            'project' => [
                'project.view', 'project.create', 'project.update', 'project.delete'
            ],
            'essentials' => [
                'essentials.view', 'essentials.create', 'essentials.update', 'essentials.delete'
            ],
            'connector' => [
                'connector.view', 'connector.create', 'connector.update', 'connector.delete'
            ],
            'productcatalogue' => [
                'productcatalogue.view', 'productcatalogue.create', 'productcatalogue.update', 'productcatalogue.delete'
            ]
        ];

        return $permissions[$moduleName] ?? [];
    }

    public static function hasModulePermissions($moduleName)
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        $modulePermissions = self::getModulePermissions($moduleName);
        
        if (empty($modulePermissions)) {
            return true; // No specific permissions required
        }

        return $user->canAny($modulePermissions);
    }

    public static function logSecurityEvent($event, $details = [])
    {
        $user = Auth::user();
        
        \Log::info("Security Event: {$event}", array_merge([
            'user_id' => $user ? $user->id : null,
            'business_id' => Session::get('business.id'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now()
        ], $details));
    }

    public static function isSecureRequest()
    {
        return request()->secure() || request()->is('localhost') || request()->is('127.0.0.1');
    }

    public static function getUserAccessibleLocations()
    {
        $user = Auth::user();
        
        if (!$user) {
            return [];
        }

        return $user->permitted_locations();
    }

    public static function canAccessLocation($locationId)
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        return \App\Models\User::can_access_this_location($locationId);
    }
}
