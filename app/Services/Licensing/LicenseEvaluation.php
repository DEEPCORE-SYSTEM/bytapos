<?php

namespace App\Services\Licensing;

/**
 * Resultado de verificar una licencia auténtica en un instante dado.
 */
final class LicenseEvaluation
{
    public const REASON_OK = 'ok';
    public const REASON_EXPIRED = 'expired';
    public const REASON_OFFLINE_GRACE_EXPIRED = 'offline_grace_expired';
    public const REASON_CLOCK_INVALID = 'clock_invalid';

    public function __construct(
        public readonly LicensePayload $license,
        public readonly string $kid,
        public readonly LicenseState $state,
        public readonly string $reason,
    ) {}

    public function isActive(): bool
    {
        return $this->state === LicenseState::Active;
    }

    /**
     * Un módulo solo se considera habilitado si la licencia está activa.
     */
    public function allowsModule(string $module): bool
    {
        return $this->isActive() && $this->license->hasModule($module);
    }
}
