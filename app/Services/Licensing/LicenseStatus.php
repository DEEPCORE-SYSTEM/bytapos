<?php

namespace App\Services\Licensing;

/**
 * Estado efectivo de la licencia de esta instalación.
 */
final class LicenseStatus
{
    public const SAAS = 'saas';             // infraestructura Bytahex: sin licencia local
    public const MISSING = 'missing';       // nunca activada
    public const INVALID = 'invalid';       // token ausente, alterado o ajeno
    public const ACTIVE = 'active';
    public const RESTRICTED = 'restricted'; // auténtica pero vencida/sin renovar/revocada

    public function __construct(
        public readonly string $state,
        public readonly ?string $reason = null,
        public readonly ?LicenseEvaluation $evaluation = null,
    ) {}

    public function isSaas(): bool
    {
        return $this->state === self::SAAS;
    }

    /** Puede operar normalmente (SaaS o licencia activa). */
    public function allowsWrites(): bool
    {
        return $this->state === self::SAAS || $this->state === self::ACTIVE;
    }

    /** Hay una licencia auténtica (activa o restringida): se permite leer e imprimir. */
    public function allowsReads(): bool
    {
        return $this->allowsWrites() || $this->state === self::RESTRICTED;
    }

    public function payload(): ?LicensePayload
    {
        return $this->evaluation?->license;
    }
}
