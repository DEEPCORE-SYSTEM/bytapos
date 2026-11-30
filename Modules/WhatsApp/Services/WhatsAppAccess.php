<?php

namespace Modules\WhatsApp\Services;

use App\Models\User;
use App\Utils\ModuleUtil;
use Modules\WhatsApp\Entities\WhatsAppConnection;

/**
 * Permisos del módulo: atención (whatsapp.attend) y administración
 * (whatsapp.configure) separados. El administrador del negocio y el
 * superadmin tienen ambos. La atención además exige acceso a la sucursal
 * de la conexión.
 */
class WhatsAppAccess
{
    public const ATTEND = 'whatsapp.attend';

    public const CONFIGURE = 'whatsapp.configure';

    public function __construct(private readonly ModuleUtil $moduleUtil) {}

    public function isBusinessAdmin(?User $user, int $businessId): bool
    {
        return $user !== null && ($user->can('superadmin') || $this->moduleUtil->is_admin($user, $businessId));
    }

    public function canConfigure(?User $user, int $businessId): bool
    {
        return $user !== null && $businessId > 0
            && ($this->isBusinessAdmin($user, $businessId) || $user->can(self::CONFIGURE));
    }

    public function canAttend(?User $user, int $businessId): bool
    {
        return $user !== null && $businessId > 0
            && ($this->isBusinessAdmin($user, $businessId) || $user->can(self::ATTEND));
    }

    public function canAttendConnection(?User $user, WhatsAppConnection $connection): bool
    {
        $businessId = (int) $connection->business_id;
        if (! $this->canAttend($user, $businessId)
            || ((int) $user->business_id !== $businessId && ! $user->can('superadmin'))) {
            return false;
        }

        if ($this->isBusinessAdmin($user, $businessId) || empty($connection->location_id)) {
            return true;
        }

        $permitted = $user->permitted_locations($businessId);

        return $permitted === 'all' || in_array((int) $connection->location_id, array_map('intval', (array) $permitted), true);
    }
}
