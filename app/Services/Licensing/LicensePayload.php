<?php

namespace App\Services\Licensing;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Contenido validado de una licencia (formato v1). Inmutable.
 * Ver docs/licensing/formato-licencia-v1.md.
 */
final class LicensePayload
{
    public const VERSION = 1;
    public const TIME_FORMAT = 'Y-m-d\TH:i:s\Z';

    private const ID_PATTERN = '/\A[A-Za-z0-9-]{1,64}\z/';
    private const INSTALLATION_ID_PATTERN = '/\A[A-Za-z0-9-]{16,64}\z/';
    private const SLUG_PATTERN = '/\A[a-z0-9_-]{1,40}\z/';
    private const MAX_MODULES = 64;

    /**
     * @param  list<string>  $modules
     */
    private function __construct(
        public readonly string $licenseId,
        public readonly string $activationId,
        public readonly string $installationId,
        public readonly string $domain,
        public readonly array $modules,
        public readonly string $plan,
        public readonly DateTimeImmutable $issuedAt,
        public readonly DateTimeImmutable $expiresAt,
        public readonly DateTimeImmutable $offlineUntil,
    ) {}

    /**
     * @throws LicenseException
     */
    public static function fromArray(#[\SensitiveParameter] mixed $data): self
    {
        if (! is_array($data) || array_is_list($data)) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        if (($data['v'] ?? null) !== self::VERSION) {
            throw new LicenseException(LicenseException::UNSUPPORTED_VERSION);
        }

        $licenseId = self::string($data, 'license_id', self::ID_PATTERN);
        $activationId = self::string($data, 'activation_id', self::ID_PATTERN);
        $installationId = self::string($data, 'installation_id', self::INSTALLATION_ID_PATTERN);
        $plan = self::string($data, 'plan', self::SLUG_PATTERN);

        $domain = $data['domain'] ?? null;
        if (! is_string($domain) || DomainNormalizer::normalize($domain) !== $domain) {
            // El servidor debe firmar el dominio ya normalizado.
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        $modules = $data['modules'] ?? null;
        if (! is_array($modules) || ! array_is_list($modules) || count($modules) > self::MAX_MODULES) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }
        foreach ($modules as $module) {
            if (! is_string($module) || preg_match(self::SLUG_PATTERN, $module) !== 1) {
                throw new LicenseException(LicenseException::INVALID_PAYLOAD);
            }
        }
        if (count(array_unique($modules)) !== count($modules)) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        $issuedAt = self::time($data, 'issued_at');
        $expiresAt = self::time($data, 'expires_at');
        $offlineUntil = self::time($data, 'offline_until');

        if ($expiresAt <= $issuedAt || $offlineUntil < $issuedAt) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        return new self($licenseId, $activationId, $installationId, $domain, $modules, $plan, $issuedAt, $expiresAt, $offlineUntil);
    }

    public function hasModule(string $module): bool
    {
        return in_array($module, $this->modules, true);
    }

    /**
     * Representación canónica para firmar (usada por el servidor y en pruebas).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'v' => self::VERSION,
            'license_id' => $this->licenseId,
            'activation_id' => $this->activationId,
            'installation_id' => $this->installationId,
            'domain' => $this->domain,
            'modules' => $this->modules,
            'plan' => $this->plan,
            'issued_at' => $this->issuedAt->format(self::TIME_FORMAT),
            'expires_at' => $this->expiresAt->format(self::TIME_FORMAT),
            'offline_until' => $this->offlineUntil->format(self::TIME_FORMAT),
        ];
    }

    /**
     * Serialización canónica: exactamente estos bytes se firman y se verifican.
     */
    public function canonicalJson(): string
    {
        return json_encode($this->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function string(array $data, string $key, string $pattern): string
    {
        $value = $data[$key] ?? null;
        if (! is_string($value) || preg_match($pattern, $value) !== 1) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        return $value;
    }

    private static function time(array $data, string $key): DateTimeImmutable
    {
        $value = $data[$key] ?? null;
        if (! is_string($value) || preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/', $value) !== 1) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        $utc = new DateTimeZone('UTC');
        $parsed = DateTimeImmutable::createFromFormat('!'.self::TIME_FORMAT, $value, $utc);
        if ($parsed === false || $parsed->format(self::TIME_FORMAT) !== $value) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        return $parsed;
    }
}
