<?php

namespace Modules\Ai\Utils;

use App\Models\User;

/**
 * Permisos del AI Center.
 *
 * Se usa `$user->can()` porque pasa por Gate::before, que concede todo al rol
 * Admin del negocio; hasAnyPermission() de Spatie no lo hace.
 */
class AiAccess
{
    public const VIEW_DASHBOARD = 'ai.view_dashboard';
    public const VIEW_COMMERCIAL = 'ai.view_commercial';
    public const USE_LAB = 'ai.use_lab';

    public const SETTINGS_SUPPORT = 'ai.settings_support';
    public const SETTINGS_VISION = 'ai.settings_vision';
    public const MANAGE_API_KEYS = 'ai.manage_api_keys';

    public const VIEW_DOCUMENTS = 'ai.view_documents';
    public const MANAGE_DOCUMENTS = 'ai.manage_documents';
    public const VIEW_DATASETS = 'ai.view_datasets';
    public const MANAGE_DATASETS = 'ai.manage_datasets';
    public const VIEW_RUNS = 'ai.view_runs';
    public const MANAGE_RUNS = 'ai.manage_runs';

    public const REPAIR_VISION = 'ai.repair_vision';

    /** Claves de ajustes agrupadas por el permiso que las controla. */
    public const SETTINGS_FIELDS = [
        self::SETTINGS_SUPPORT => [
            'support_enabled', 'support_provider', 'support_model',
            'support_prompt', 'support_scope', 'support_handoff_channel',
        ],
        self::SETTINGS_VISION => [
            'vision_enabled', 'vision_provider', 'vision_model', 'vision_use_cases',
        ],
        self::MANAGE_API_KEYS => [
            'openai_api_key', 'training_device', 'training_stack', 'dataset_notes',
        ],
    ];

    public static function all(): array
    {
        return [
            self::VIEW_DASHBOARD, self::VIEW_COMMERCIAL, self::USE_LAB,
            self::SETTINGS_SUPPORT, self::SETTINGS_VISION, self::MANAGE_API_KEYS,
            self::VIEW_DOCUMENTS, self::MANAGE_DOCUMENTS,
            self::VIEW_DATASETS, self::MANAGE_DATASETS,
            self::VIEW_RUNS, self::MANAGE_RUNS,
            self::REPAIR_VISION,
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
}
